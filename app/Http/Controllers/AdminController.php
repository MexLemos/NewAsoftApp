<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function dashboard()
    {
        $acessosSite = 0;
        $acessosHoje = 0;
        $visitantesUnicos = 0;
        $recentVisits = collect();
        try {
            \App\Models\SiteVisit::ensureTableExists();
            $acessosSite = \App\Models\SiteVisit::count();
            $acessosHoje = \App\Models\SiteVisit::whereDate('created_at', \Carbon\Carbon::today())->count();
            $visitantesUnicos = \App\Models\SiteVisit::distinct('ip')->count('ip');
            $recentVisits = \App\Models\SiteVisit::latest()->take(6)->get();
        } catch (\Throwable $e) {}

        $metrics = [
            'cursos_vendidos' => \App\Models\Enrollment::where('status', 'active')->count(),
            'alunos_ativos' => \App\Models\User::whereHas('roles', function($q){
                $q->whereIn('name', ['aluno', 'cliente', 'empresa']);
            })->orWhereDoesntHave('roles')->count(),
            'produtos_catalogo' => \App\Models\Product::count(),
            'parceiros' => \App\Models\Partner::count(),
            'acessos_site' => $acessosSite,
            'acessos_hoje' => $acessosHoje,
            'visitantes_unicos' => $visitantesUnicos,
        ];
        
        // Orders (Leads with orders)
        $recentOrders = \App\Models\Lead::where('message', 'like', '%PEDIDO DE COMPRA%')->latest()->take(5)->get();
        // Just contact leads
        $recentLeads = \App\Models\Lead::where('message', 'not like', '%PEDIDO DE COMPRA%')->latest()->take(5)->get();

        return view('admin.dashboard', compact('metrics', 'recentOrders', 'recentLeads', 'recentVisits'));
    }

    public function produtos()
    {
        $defaultCategories = [
            'Computadores' => 'computadores',
            'Redes e Conectividade' => 'redes-e-conectividade',
            'Material de Escritório' => 'material-de-escritorio',
            'Outros' => 'outros'
        ];

        foreach ($defaultCategories as $name => $slug) {
            \App\Models\ProductCategory::firstOrCreate(
                ['slug' => $slug],
                ['name' => $name]
            );
        }

        $products = \App\Models\Product::with('category')->latest()->get();
        $categories = \App\Models\ProductCategory::all();
        return view('admin.produtos', compact('products', 'categories'));
    }

    public function servicos()
    {
        \App\Models\Service::ensureColumnsExist();
        $services = \App\Models\Service::latest()->get();
        return view('admin.servicos', compact('services'));
    }

    public function usuarios(Request $request)
    {
        \App\Models\User::ensureRegistrationColumnsExist();
        $search       = trim((string) $request->input('search', ''));
        $roleFilter   = strtolower(trim((string) $request->input('role', '')));
        $statusFilter = strtolower(trim((string) $request->input('status', '')));

        // Pedidos de inscrição online pendentes de análise (painel de aprovação rápida)
        $pendingUsers = \App\Models\User::with('roles')
            ->where('registration_status', 'pending')
            ->latest()
            ->get();

        // Escopo principal: clientes, alunos, empresas ou utilizadores sem função
        $query = \App\Models\User::with('roles')->where(function ($scope) {
            $scope->whereHas('roles', function ($q) {
                $q->whereIn('name', ['aluno', 'cliente', 'empresa']);
            })->orWhereDoesntHave('roles');
        });

        // ----- Filtro por tipo / função -----
        if ($roleFilter !== '') {
            if ($roleFilter === 'sem_funcao') {
                $query->whereDoesntHave('roles');
            } elseif (in_array($roleFilter, ['aluno', 'cliente', 'empresa'], true)) {
                $query->whereHas('roles', function ($q) use ($roleFilter) {
                    $q->where('name', $roleFilter);
                });
            }
        }

        // ----- Filtro por estado -----
        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        } elseif ($statusFilter === 'pending') {
            $query->where('registration_status', 'pending');
        } elseif ($statusFilter === 'rejected') {
            $query->where('registration_status', 'rejected');
        }

        // ----- Pesquisa -----
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // ----- Ordenação: Inativos ficam SEMPRE no fim da lista -----
        $query->orderByRaw('CASE WHEN is_active = 1 THEN 0 ELSE 1 END ASC');

        $allowedSorts = ['name', 'email'];
        $sort = $request->input('sort');
        $dir  = strtolower((string) $request->input('dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        if (in_array($sort, $allowedSorts, true)) {
            $query->orderBy($sort, $dir);
        } else {
            $query->orderBy('name', 'asc');
        }

        // ----- Paginação (10 por página) -----
        $users = $query->orderByDesc('id')->paginate(10)->withQueryString();

        return view('admin.usuarios', compact('users', 'pendingUsers', 'roleFilter', 'statusFilter'));
    }

    public function funcionarios()
    {
        $users = \App\Models\User::whereHas('roles', function($q){
            $q->whereNotIn('name', ['aluno', 'cliente', 'empresa']);
        })->latest()->get();
        return view('admin.funcionarios', compact('users'));
    }

    public function emitirCertificadoManual($userId, Request $request)
    {
        $request->validate(['course_id' => 'required|exists:courses,id']);
        
        $user = \App\Models\User::findOrFail($userId);
        
        // Ensure user is enrolled (manually)
        $enrollment = \App\Models\Enrollment::firstOrCreate([
            'user_id' => $user->id,
            'course_id' => $request->course_id,
        ], [
            'status' => 'active',
            'progress_percent' => 100
        ]);
        
        // Se já existia, podemos forçar o progresso a 100% (assumindo que o Admin confirmou)
        if ($enrollment->progress_percent < 100) {
            $enrollment->update(['progress_percent' => 100]);
        }

        $certificado = \App\Models\Certificate::firstOrCreate(
            ['user_id' => $user->id, 'course_id' => $request->course_id],
            ['certificate_code' => strtoupper(\Illuminate\Support\Str::random(12))]
        );

        $course = \App\Models\Course::find($request->course_id);
        activity('certificados')
            ->causedBy(auth()->user())
            ->withProperties([
                'ip'           => request()->ip(),
                'aluno_id'     => $user->id,
                'aluno_nome'   => $user->name,
                'curso'        => $course->title ?? 'N/D',
                'codigo'       => $certificado->certificate_code,
            ])
            ->log('Certificado emitido manualmente para: ' . $user->name . ' — Curso: ' . ($course->title ?? 'N/D'));

        return redirect()->route('lms.certificados.show', $certificado->certificate_code);
    }

    public function leads()
    {
        $leads = \App\Models\Lead::latest()->get();
        $totalLeads = $leads->count();
        $leadsHoje = \App\Models\Lead::whereDate('created_at', \Carbon\Carbon::today())->count();
        $leadsQualificados = \App\Models\Lead::where('status', 'qualified')->count();
        $taxaConversao = $totalLeads > 0 ? round(($leadsQualificados / $totalLeads) * 100, 1) : 0;

        // Estatísticas reais de acessos ao site
        \App\Models\SiteVisit::ensureTableExists();
        $totalAcessos = 0;
        $acessosHoje = 0;
        $acessosSemana = 0;
        $visitantesUnicos = 0;
        $recentVisits = collect();
        $topPages = collect();
        $ultimaVisita = null;

        try {
            $totalAcessos = \App\Models\SiteVisit::count();
            $acessosHoje = \App\Models\SiteVisit::whereDate('created_at', \Carbon\Carbon::today())->count();
            $acessosSemana = \App\Models\SiteVisit::where('created_at', '>=', \Carbon\Carbon::now()->subDays(7))->count();
            $visitantesUnicos = \App\Models\SiteVisit::distinct('ip')->count('ip');
            $recentVisits = \App\Models\SiteVisit::latest()->take(30)->get();
            $topPages = \App\Models\SiteVisit::select('path', \Illuminate\Support\Facades\DB::raw('count(*) as total'))
                ->groupBy('path')
                ->orderByDesc('total')
                ->take(5)
                ->get();
            $ultimaVisita = \App\Models\SiteVisit::latest()->first();
        } catch (\Throwable $e) {}

        return view('admin.leads', compact(
            'leads', 
            'totalLeads', 
            'leadsHoje', 
            'leadsQualificados', 
            'taxaConversao',
            'totalAcessos',
            'acessosHoje',
            'acessosSemana',
            'visitantesUnicos',
            'recentVisits',
            'topPages',
            'ultimaVisita'
        ));
    }

    public function destroyLead($id)
    {
        $lead = \App\Models\Lead::findOrFail($id);
        $leadName = $lead->name;
        $leadEmail = $lead->email;
        $lead->delete();

        activity('leads')
            ->causedBy(auth()->user())
            ->withProperties(['ip' => request()->ip(), 'lead_email' => $leadEmail])
            ->log('Notificação / Lead eliminada: ' . $leadName . ' (' . $leadEmail . ')');

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Notificação excluída com sucesso!',
                'remaining' => \App\Models\Lead::where('status', 'new')->count()
            ]);
        }

        return redirect()->back()->with('success', "Notificação de {$leadName} excluída com sucesso!");
    }

    public function markLeadRead($id)
    {
        $lead = \App\Models\Lead::findOrFail($id);
        if ($lead->status === 'new') {
            $lead->update(['status' => 'contacted']);
        }

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Notificação marcada como vista.',
                'remaining' => \App\Models\Lead::where('status', 'new')->count()
            ]);
        }

        return redirect()->back()->with('success', 'Notificação marcada como vista.');
    }

    public function markAllLeadsRead()
    {
        \App\Models\Lead::where('status', 'new')->update(['status' => 'contacted']);

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Todas as notificações foram marcadas como lidas.',
                'remaining' => 0
            ]);
        }

        return redirect()->back()->with('success', 'Todas as notificações foram marcadas como lidas.');
    }

    public function bulkDestroyLeads(Request $request)
    {
        if ($request->has('clear_all') && $request->clear_all === 'qualified') {
            $count = \App\Models\Lead::where('status', 'qualified')->count();
            \App\Models\Lead::where('status', 'qualified')->delete();
            return redirect()->back()->with('success', "{$count} notificações/pedidos concluídos foram excluídos com sucesso!");
        }

        if ($request->has('clear_all') && $request->clear_all === 'all') {
            $count = \App\Models\Lead::count();
            \App\Models\Lead::truncate();
            return redirect()->back()->with('success', "Todas as {$count} notificações/leads foram excluídas com sucesso!");
        }

        $ids = $request->input('ids', []);
        if (!empty($ids) && is_array($ids)) {
            $count = \App\Models\Lead::whereIn('id', $ids)->delete();
            return redirect()->back()->with('success', "{$count} notificações selecionadas foram excluídas com sucesso!");
        }

        return redirect()->back()->with('error', 'Nenhuma notificação selecionada para exclusão.');
    }

    public function resetVisits(Request $request)
    {
        try {
            \App\Models\SiteVisit::truncate();
            return redirect()->back()->with('success', 'Histórico de acessos ao site limpo com sucesso!');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Erro ao limpar acessos: ' . $e->getMessage());
        }
    }

    public function approveLeadCourses($id)
    {
        $lead = \App\Models\Lead::findOrFail($id);
        
        $user = \App\Models\User::where('email', $lead->email)->first();
        if ($user) {
            \App\Models\Enrollment::where('user_id', $user->id)
                ->where('status', 'pending')
                ->update(['status' => 'active']);
        }
        
        $lead->update(['status' => 'qualified']);
        return redirect()->back()->with('success', 'Pagamento aprovado e cursos liberados com sucesso!');
    }

    public function configuracoes()
    {
        $partners = \App\Models\Partner::latest()->get();
        $settingsData = \App\Models\Setting::pluck('value', 'key')->toArray();
        return view('admin.configuracoes', compact('partners', 'settingsData'));
    }

    public function storeItem(Request $request)
    {
        if ($request->filled('link')) {
            $rawLink = trim((string) $request->input('link'));
            if (!preg_match('/^(https?:\/\/|\/|#|javascript:|data:)/i', $rawLink)) {
                $rawLink = 'https://' . $rawLink;
            }
            $request->merge(['link' => $rawLink]);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string',
            'price' => 'nullable|numeric|min:0',
            'description' => 'required|string',
            'link' => ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/)/i'],
        ]);

        $slug = \Illuminate\Support\Str::slug($request->name) . '-' . time();
        $price = $request->price ?? 0;

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('produtos', 'public');
        }

        if ($request->category === 'curso') {
            $cat = \App\Models\Category::firstOrCreate(['name' => 'Geral', 'slug' => 'geral']);
            \App\Models\Course::create([
                'title' => $request->name,
                'slug' => $slug,
                'description' => $request->description,
                'price' => $price,
                'category_id' => $cat->id,
            ]);
        } elseif ($request->category === 'produto') {
            \App\Models\Product::create([
                'name' => $request->name,
                'slug' => $slug,
                'description' => $request->description,
                'price' => $price,
                'product_category_id' => $request->product_category_id,
                'image' => $imagePath,
                'is_featured' => $request->has('is_featured'),
            ]);
        } elseif ($request->category === 'servico') {
            \App\Models\Service::ensureColumnsExist();
            $serviceData = [
                'title' => $request->name,
                'slug' => $slug,
                'description' => $request->description,
                'icon' => $imagePath,
                'is_featured' => $request->has('is_featured'),
            ];
            if (\Illuminate\Support\Facades\Schema::hasColumn('services', 'link')) {
                $serviceData['link'] = $request->filled('link') ? trim($request->link) : null;
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn('services', 'price')) {
                $serviceData['price'] = $request->filled('price') ? (float) $request->price : null;
            }
            \App\Models\Service::create($serviceData);
        }

        return redirect()->back()->with('success', 'Item adicionado com sucesso!');
    }

    public function storeUser(Request $request)
    {
        \App\Models\User::ensureRegistrationColumnsExist();
        $actor = auth()->user();
        if (!$actor || !$actor->hasAnyRole(['admin', 'tech'])) {
            abort(403, 'Apenas administradores e técnicos podem adicionar utilizadores.');
        }

        $roleName = strtolower(trim((string) $request->input('role', 'aluno')));
        $studentRoles = ['aluno', 'cliente', 'empresa'];

        // Técnico (Tech) só pode adicionar alunos/clientes/empresas
        if (!$actor->hasRole('admin') && !in_array($roleName, $studentRoles, true)) {
            abort(403, 'Apenas administradores podem adicionar membros da equipa interna.');
        }

        // Normalizar email (opcional para alunos/clientes/empresas; obrigatório para equipa interna)
        $normalizedEmail = $request->filled('email')
            ? mb_strtolower(trim((string) $request->input('email')), 'UTF-8')
            : null;
        $request->merge(['email' => $normalizedEmail]);

        $isStudentRole = in_array($roleName, $studentRoles, true);

        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => ($isStudentRole ? 'nullable' : 'required') . '|string|lowercase|email|max:255|unique:users,email',
            'password' => 'nullable|string|min:8',
            'phone'    => 'nullable|string|max:25',
            'role'     => 'required|string',
        ], [
            'email.unique' => 'Este endereço de e-mail já se encontra registado no sistema.',
        ]);

        // Verificação reforçada de e-mail único (case-insensitive) quando informado
        if ($normalizedEmail !== null && \App\Models\User::whereNotNull('email')->whereRaw('LOWER(email) = ?', [$normalizedEmail])->exists()) {
            return redirect()->back()->withInput()->withErrors(['email' => 'Este endereço de e-mail já se encontra registado no sistema.']);
        }

        $passwordToUse = $request->password;
        $requirePasswordChange = false;

        if (!$passwordToUse && $isStudentRole) {
            $passwordToUse = '1a2b3c4d';
            $requirePasswordChange = true;
        } elseif (!$passwordToUse) {
            $passwordToUse = '1a2b3c4d'; // Fallback
        }

        $user = \App\Models\User::create([
            'name'                    => trim($request->name),
            'email'                   => $normalizedEmail,
            'phone'                   => $request->filled('phone') ? trim($request->phone) : null,
            'password'                => \Illuminate\Support\Facades\Hash::make($passwordToUse),
            'is_active'               => true,
            'registration_status'     => 'approved',
            'require_password_change' => $requirePasswordChange,
        ]);

        if (class_exists(\Spatie\Permission\Models\Role::class)) {
            $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => $roleName]);
            $user->assignRole($role);
        }

        activity('utilizadores')
            ->causedBy($actor)
            ->withProperties(['ip' => request()->ip(), 'novo_user' => $user->email ?? 'sem-email', 'role' => $roleName])
            ->log('Novo utilizador criado: ' . $user->name . ' (' . $roleName . ')');

        return redirect()->back()->with('success', 'Usuário criado com sucesso!');
    }

    public function updateUser(Request $request, $id)
    {
        \App\Models\User::ensureRegistrationColumnsExist();
        $actor = auth()->user();
        $user = \App\Models\User::findOrFail($id);
        $studentRoles = ['aluno', 'cliente', 'empresa'];

        $roleName = strtolower(trim((string) $request->input('role', 'aluno')));

        // Técnico (Tech) só pode editar alunos/clientes/empresas e manter papéis de cliente/aluno
        if (!$actor->hasRole('admin')) {
            if ($user->hasAnyRole(['admin', 'tech', 'formador', 'instrutor']) || !in_array($roleName, $studentRoles, true)) {
                abort(403, 'Sem permissão para editar este perfil de utilizador.');
            }
        }

        $normalizedEmail = $request->filled('email')
            ? mb_strtolower(trim((string) $request->input('email')), 'UTF-8')
            : null;
        $request->merge(['email' => $normalizedEmail]);

        $isStudentRole = in_array($roleName, $studentRoles, true);

        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => ($isStudentRole ? 'nullable' : 'required') . '|string|lowercase|email|max:255|unique:users,email,' . $id,
            'password' => 'nullable|string|min:8',
            'phone'    => 'nullable|string|max:25',
            'role'     => 'required|string',
        ], [
            'email.unique' => 'Este endereço de e-mail já se encontra registado no sistema.',
        ]);

        if ($normalizedEmail !== null && \App\Models\User::whereNotNull('email')->where('id', '!=', $id)->whereRaw('LOWER(email) = ?', [$normalizedEmail])->exists()) {
            return redirect()->back()->withInput()->withErrors(['email' => 'Este endereço de e-mail já se encontra registado no sistema.']);
        }

        $user->name      = trim($request->name);
        $user->email     = $normalizedEmail;
        $user->phone     = $request->filled('phone') ? trim($request->phone) : null;
        $user->is_active = $request->has('is_active');

        if ($user->is_active && ($user->registration_status ?? 'approved') === 'pending') {
            $user->registration_status = 'approved';
        }

        if ($request->filled('password')) {
            $user->password = \Illuminate\Support\Facades\Hash::make($request->password);
        }

        $user->save();

        if (class_exists(\Spatie\Permission\Models\Role::class)) {
            $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => $roleName]);
            $user->syncRoles([$role]);
        }

        activity('utilizadores')
            ->causedBy($actor)
            ->withProperties(['ip' => request()->ip(), 'user_editado' => $user->email ?? 'sem-email'])
            ->log('Utilizador editado: ' . $user->name);

        return redirect()->back()->with('success', 'Usuário atualizado com sucesso!');
    }

    public function approveUser($id)
    {
        \App\Models\User::ensureRegistrationColumnsExist();
        $user = \App\Models\User::findOrFail($id);
        $user->registration_status = 'approved';
        $user->is_active = true;
        $user->save();

        if (class_exists(\Spatie\Permission\Models\Role::class) && $user->roles()->count() === 0) {
            $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'aluno']);
            $user->assignRole($role);
        }

        if ($user->email) {
            \App\Models\Lead::where('email', $user->email)
                ->where('message', 'like', '%INSCRIÇÃO ONLINE PENDENTE%')
                ->update(['status' => 'qualified']);

            try {
                \Illuminate\Support\Facades\Mail::raw(
                    "Olá {$user->name},\n\n"
                    . "A sua inscrição na plataforma ASoftMedia foi APROVADA!\n"
                    . "Já pode iniciar sessão com o seu e-mail ({$user->email}) e a senha definida no registo.\n\n"
                    . "Bem-vindo(a)!\nEquipa ASoftMedia",
                    function ($msg) use ($user) {
                        $msg->to($user->email, $user->name)
                            ->subject('ASoftMedia - Inscrição Aprovada!');
                    }
                );
            } catch (\Throwable $e) {
            }
        }

        activity('utilizadores')
            ->causedBy(auth()->user())
            ->withProperties(['ip' => request()->ip(), 'user_id' => $user->id, 'email' => $user->email])
            ->log('Inscrição online aprovada: ' . $user->name . ' (' . ($user->email ?? 'sem email') . ')');

        return redirect()->back()->with('success', "Inscrição de {$user->name} aprovada! A conta está ativa e pronta para acesso.");
    }

    public function rejectUser($id)
    {
        \App\Models\User::ensureRegistrationColumnsExist();
        $user = \App\Models\User::findOrFail($id);
        $user->registration_status = 'rejected';
        $user->is_active = false;
        $user->save();

        if ($user->email) {
            \App\Models\Lead::where('email', $user->email)
                ->where('message', 'like', '%INSCRIÇÃO ONLINE PENDENTE%')
                ->update(['status' => 'contacted']);

            try {
                \Illuminate\Support\Facades\Mail::raw(
                    "Olá {$user->name},\n\n"
                    . "Lamentamos informar que o seu pedido de inscrição na ASoftMedia não foi aprovado neste momento.\n"
                    . "Para mais esclarecimentos, entre em contacto com a nossa equipa.\n\n"
                    . "Cumprimentos,\nEquipa ASoftMedia",
                    function ($msg) use ($user) {
                        $msg->to($user->email, $user->name)
                            ->subject('ASoftMedia - Atualização sobre a sua inscrição');
                    }
                );
            } catch (\Throwable $e) {
            }
        }

        activity('utilizadores')
            ->causedBy(auth()->user())
            ->withProperties(['ip' => request()->ip(), 'user_id' => $user->id, 'email' => $user->email])
            ->log('Inscrição online recusada: ' . $user->name . ' (' . ($user->email ?? 'sem email') . ')');

        return redirect()->back()->with('success', "Inscrição de {$user->name} foi recusada e a conta permanece bloqueada.");
    }

    public function destroyUser($id)
    {
        $user = \App\Models\User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'Não pode eliminar a sua própria conta.');
        }

        if ($user->hasRole('admin') && \App\Models\User::role('admin')->count() <= 1) {
            return back()->with('error', 'Não é possível eliminar o único administrador do sistema.');
        }

        $email = $user->email;
        $name = $user->name;
        $user->delete();

        activity('utilizadores')
            ->causedBy(auth()->user())
            ->withProperties(['ip' => request()->ip(), 'user_removido' => $email])
            ->log('Utilizador eliminado: ' . $name . ' (' . $email . ')');

        return back()->with('success', "Utilizador {$name} ({$email}) eliminado com sucesso!");
    }

    public function cursos()
    {
        $courses = \App\Models\Course::with('category')->latest()->get();
        
        $defaultCategories = [
            'Desenvolvimento' => 'desenvolvimento',
            'Redes' => 'redes',
            'Gestão e Administração' => 'gestao-e-administracao',
            'Geral' => 'geral'
        ];

        foreach ($defaultCategories as $name => $slug) {
            \App\Models\Category::firstOrCreate(
                ['slug' => $slug],
                ['name' => $name]
            );
        }

        $categories = \App\Models\Category::all();

        return view('admin.cursos', compact('courses', 'categories'));
    }

    public function storeCurso(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'description' => 'required|string',
            'price' => 'required|numeric',
            'level' => 'required|in:basic,intermediate,advanced',
            'workload_hours' => 'nullable|integer|min:1',
            'thumbnail' => 'nullable|image',
        ]);

        $validated['slug'] = \Illuminate\Support\Str::slug($request->title) . '-' . time();
        $validated['is_published'] = $request->has('is_published');
        $validated['is_free'] = $request->has('is_free');
        $validated['workload_hours'] = $request->filled('workload_hours') ? (int)$request->workload_hours : null;

        if ($request->hasFile('thumbnail')) {
            $validated['thumbnail'] = $request->file('thumbnail')->store('courses', 'public');
        }

        \App\Models\Course::create($validated);

        return back()->with('success', 'Item cadastrado com sucesso!');
    }

    public function updateCurso(Request $request, $id)
    {
        $course = \App\Models\Course::findOrFail($id);
        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'description' => 'required|string',
            'price' => 'required|numeric',
            'level' => 'required|in:basic,intermediate,advanced',
            'workload_hours' => 'nullable|integer|min:1',
            'thumbnail' => 'nullable|image',
        ]);

        $validated['is_published'] = $request->has('is_published');
        $validated['is_free'] = $request->has('is_free');
        $validated['workload_hours'] = $request->filled('workload_hours') ? (int)$request->workload_hours : null;

        if ($request->hasFile('thumbnail')) {
            $validated['thumbnail'] = $request->file('thumbnail')->store('courses', 'public');
        }

        $course->update($validated);

        return back()->with('success', 'Curso atualizado com sucesso!');
    }

    public function destroyCurso($id)
    {
        $course = \App\Models\Course::findOrFail($id);
        $course->delete();
        return back()->with('success', 'Curso removido com sucesso!');
    }

    public function destroyProduct($id)
    {
        $product = \App\Models\Product::findOrFail($id);
        $product->delete();
        return back()->with('success', 'Produto removido com sucesso!');
    }

    public function updateProduct(Request $request, $id)
    {
        $product = \App\Models\Product::findOrFail($id);
        
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'product_category_id' => 'required|exists:product_categories,id'
        ]);

        $product->name = $request->name;
        $product->description = $request->description;
        $product->product_category_id = $request->product_category_id;
        $product->price = $request->price ? (float)$request->price : 0;
        $product->is_featured = $request->has('is_featured');
        
        if ($request->hasFile('image')) {
            $product->image = $request->file('image')->store('produtos', 'public');
        }
        
        $product->save();
        return back()->with('success', 'Produto atualizado com sucesso!');
    }

    public function destroyService($id)
    {
        $service = \App\Models\Service::findOrFail($id);
        $service->delete();
        return back()->with('success', 'Serviço removido com sucesso!');
    }

    public function updateService(Request $request, $id)
    {
        \App\Models\Service::ensureColumnsExist();
        $service = \App\Models\Service::findOrFail($id);

        if ($request->filled('link')) {
            $rawLink = trim((string) $request->input('link'));
            if (!preg_match('/^(https?:\/\/|\/|#|javascript:|data:)/i', $rawLink)) {
                $rawLink = 'https://' . $rawLink;
            }
            $request->merge(['link' => $rawLink]);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'link' => ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/)/i'],
            'price' => 'nullable|numeric|min:0',
        ]);

        $service->title = $request->name;
        $service->description = $request->description;
        if (\Illuminate\Support\Facades\Schema::hasColumn('services', 'link')) {
            $service->link = $request->filled('link') ? trim($request->link) : null;
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('services', 'price')) {
            $service->price = $request->filled('price') ? (float) $request->price : null;
        }
        $service->is_featured = $request->has('is_featured');

        if ($request->hasFile('image')) {
            $service->icon = $request->file('image')->store('produtos', 'public');
        }

        $service->save();
        return back()->with('success', 'Serviço atualizado com sucesso!');
    }

    public function updateConfiguracoes(Request $request)
    {
        $request->validate([
            'company_name' => 'nullable|string',
            'contact_email' => 'nullable|email',
            'address' => 'nullable|string',
            'facebook' => 'nullable|url',
            'instagram' => 'nullable|url',
            'sms_provider' => 'nullable|string|in:log,smsgate,traccar,telcosms,twilio,custom_http',
            'sms_api_key' => 'nullable|string|max:255',
            'sms_api_secret' => 'nullable|string|max:255',
            'sms_sender' => 'nullable|string|max:50',
            'sms_api_url' => 'nullable|url|max:500',
            'sms_payment_template' => 'nullable|string|max:500',
        ]);

        $settings = [
            'company_name' => $request->company_name,
            'contact_email' => $request->contact_email,
            'address' => $request->address,
            'facebook' => $request->facebook,
            'instagram' => $request->instagram,
            'sms_provider' => $request->input('sms_provider', 'log'),
            'sms_api_key' => $request->input('sms_api_key'),
            'sms_api_secret' => $request->input('sms_api_secret'),
            'sms_sender' => $request->input('sms_sender'),
            'sms_api_url' => $request->input('sms_api_url'),
            'sms_payment_template' => $request->input('sms_payment_template'),
        ];
        
        for ($i=1; $i<=3; $i++) {
            if ($request->has('banner_'.$i.'_title')) {
                $settings['banner_'.$i.'_title'] = $request->input('banner_'.$i.'_title');
            }
            if ($request->has('banner_'.$i.'_subtitle')) {
                $settings['banner_'.$i.'_subtitle'] = $request->input('banner_'.$i.'_subtitle');
            }
            if ($request->has('banner_'.$i.'_desc')) {
                $settings['banner_'.$i.'_desc'] = $request->input('banner_'.$i.'_desc');
            }
            if ($request->hasFile('banner_'.$i.'_img')) {
                $settings['banner_'.$i.'_img'] = $request->file('banner_'.$i.'_img')->store('banners', 'public');
            }
        }

        foreach ($settings as $key => $value) {
            \App\Models\Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }

        return redirect()->back()->with('success', 'Configurações atualizadas com sucesso!');
    }

    public function testSms(Request $request, \App\Services\SmsService $smsService)
    {
        $request->validate([
            'test_phone' => 'required|string|max:25',
            'test_message' => 'nullable|string|max:320',
        ]);

        $company = \App\Models\Setting::where('key', 'company_name')->value('value') ?: config('app.name', 'ASoftMedia');
        $body = $request->filled('test_message')
            ? trim($request->test_message)
            : "{$company}: Teste de envio de SMS configurado com sucesso!";

        $result = $smsService->send($request->test_phone, $body, ['type' => 'manual_test']);

        if ($result['sent']) {
            return redirect()->back()->with('success', $result['message']);
        }

        return redirect()->back()->with('error', $result['message']);
    }

    public function storePartner(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'logo' => 'required|image',
            'website_url' => 'nullable|url',
        ]);

        \App\Models\Partner::create([
            'name' => $request->name,
            'logo_url' => $request->file('logo')->store('partners', 'public'),
            'website_url' => $request->website_url,
        ]);

        return redirect()->back()->with('success', 'Parceiro adicionado com sucesso!');
    }

    public function updatePartner(Request $request, $id)
    {
        $partner = \App\Models\Partner::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'logo' => 'nullable|image',
            'website_url' => 'nullable|url',
        ]);

        $partner->name = $request->name;
        $partner->website_url = $request->website_url;

        if ($request->hasFile('logo')) {
            $partner->logo_url = $request->file('logo')->store('partners', 'public');
        }

        $partner->save();

        return redirect()->back()->with('success', 'Parceiro atualizado com sucesso!');
    }

    public function destroyPartner($id)
    {
        $partner = \App\Models\Partner::findOrFail($id);
        $partner->delete();
        return redirect()->back()->with('success', 'Parceiro removido com sucesso!');
    }

    public function cursosConteudos($id)
    {
        $course = \App\Models\Course::with(['modules.lessons' => function($q){ $q->orderBy('order_index'); }])->findOrFail($id);
        return view('admin.cursos_conteudos', compact('course'));
    }

    public function storeModule(Request $request, $id)
    {
        $request->validate(['title' => 'required|string|max:255', 'order_index' => 'nullable|integer']);
        $course = \App\Models\Course::findOrFail($id);
        $course->modules()->create([
            'title' => $request->title,
            'order_index' => $request->order_index ?? 0,
        ]);
        return redirect()->back()->with('success', 'Módulo adicionado com sucesso!');
    }

    public function updateModule(Request $request, $id)
    {
        $request->validate(['title' => 'required|string|max:255', 'order_index' => 'nullable|integer']);
        $module = \App\Models\Module::findOrFail($id);
        $module->update([
            'title' => $request->title,
            'order_index' => $request->order_index ?? 0,
        ]);
        return redirect()->back()->with('success', 'Módulo atualizado com sucesso!');
    }

    public function destroyModule($id)
    {
        $module = \App\Models\Module::findOrFail($id);
        $module->delete();
        return redirect()->back()->with('success', 'Módulo eliminado com sucesso!');
    }

    public function storeLesson(Request $request, $id)
    {
        $request->validate([
            'title' => 'required|string|max:255', 
            'type' => 'nullable|string|in:video,quiz,project',
            'description' => 'nullable|string', 
            'video_url' => 'nullable|string', 
            'attachment_url' => 'nullable|string', 
            'order_index' => 'nullable|integer',
            'duration_minutes' => 'nullable|integer'
        ]);
        $module = \App\Models\Module::findOrFail($id);
        
        $contentData = null;
        if ($request->type === 'project') {
            $contentData = [
                'require_github' => $request->has('require_github'),
                'linkedin_mention' => $request->has('linkedin_mention')
            ];
        } elseif ($request->type === 'quiz') {
            $contentData = [
                'quiz' => $request->quiz // Array com as perguntas e respostas
            ];
        }

        $module->lessons()->create([
            'title' => $request->title,
            'type' => $request->type ?? 'video',
            'description' => $request->description,
            'video_url' => $request->video_url,
            'attachment_url' => $request->attachment_url,
            'order_index' => $request->order_index ?? 0,
            'duration_minutes' => $request->duration_minutes ?? 0,
            'content_data' => $contentData
        ]);
        return redirect()->back()->with('success', 'Item adicionado com sucesso!');
    }

    public function updateLesson(Request $request, $id)
    {
        $request->validate([
            'title' => 'required|string|max:255', 
            'description' => 'nullable|string', 
            'video_url' => 'nullable|string', 
            'attachment_url' => 'nullable|string', 
            'order_index' => 'nullable|integer',
            'duration_minutes' => 'nullable|integer'
        ]);
        $lesson = \App\Models\Lesson::findOrFail($id);

        $contentData = $lesson->content_data;
        if ($lesson->type === 'project') {
            $contentData = [
                'require_github' => $request->has('require_github'),
                'linkedin_mention' => $request->has('linkedin_mention')
            ];
        } elseif ($lesson->type === 'quiz') {
            $contentData = [
                'quiz' => $request->quiz // Array com as perguntas e respostas
            ];
        }

        $lesson->update([
            'title' => $request->title,
            'description' => $request->description,
            'video_url' => $request->video_url,
            'attachment_url' => $request->attachment_url,
            'order_index' => $request->order_index ?? 0,
            'duration_minutes' => $request->duration_minutes ?? 0,
            'content_data' => $contentData
        ]);
        return redirect()->back()->with('success', 'Item atualizado com sucesso!');
    }

    public function destroyLesson($id)
    {
        $lesson = \App\Models\Lesson::findOrFail($id);
        $lesson->delete();
        return redirect()->back()->with('success', 'Aula eliminada com sucesso!');
    }
}
