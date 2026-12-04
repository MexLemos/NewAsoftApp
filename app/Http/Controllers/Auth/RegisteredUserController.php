<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\User;
use App\Services\RegistrationSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function __construct(protected RegistrationSecurityService $security)
    {
    }

    /**
     * Display the registration view.
     */
    public function create(Request $request): View
    {
        $challenge = $this->security->generateChallenge($request);

        return view('auth.register', [
            'captchaQuestion' => $challenge['question'],
            'regToken'        => $challenge['token'],
        ]);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        // 1. Armadilhas anti-bot (honeypots + tempo mínimo de preenchimento)
        $trapCheck = $this->security->verifyBotTraps($request);
        if (!empty($trapCheck['blocked'])) {
            return redirect()->route('login')->with(
                'registration_pending',
                'Pedido recebido. Caso os seus dados sejam válidos, a nossa equipa entrará em contacto.'
            );
        }

        if (!empty($trapCheck['expired'])) {
            throw ValidationException::withMessages([
                'email' => 'O formulário expirou por segurança. Por favor, recarregue a página e tente novamente.',
            ]);
        }

        // 2. Normalizar e-mail para minúsculas antes de qualquer validação de unicidade
        $normalizedEmail = $this->security->normalizeEmail($request->input('email'));
        $request->merge([
            'email' => $normalizedEmail,
            'name'  => trim((string) $request->input('name')),
        ]);

        // 3. Validar desafio matemático anti-bot
        if (!$this->security->verifyMathChallenge($request)) {
            throw ValidationException::withMessages([
                'security_answer' => 'Resposta de verificação incorreta. Por favor, resolva a soma corretamente.',
            ]);
        }

        // 4. Validação padrão dos campos (incluindo e-mail único)
        $request->validate([
            'name'     => ['required', 'string', 'min:3', 'max:255'],
            'email'    => ['required', 'string', 'lowercase', 'email:rfc', 'max:255', 'unique:' . User::class . ',email'],
            'phone'    => ['nullable', 'string', 'max:25'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'email.unique' => 'Este endereço de e-mail já se encontra registado no sistema.',
        ]);

        // 5. Verificação reforçada de e-mail único (case-insensitive)
        if ($this->security->isEmailAlreadyRegistered($normalizedEmail)) {
            throw ValidationException::withMessages([
                'email' => 'Este endereço de e-mail já se encontra registado no sistema.',
            ]);
        }

        // 6. Inspeção anti-spam / e-mails suspeitos ou temporários
        $suspiciousError = $this->security->inspectSuspiciousInput($request->name, $normalizedEmail, $request);
        if ($suspiciousError !== null) {
            throw ValidationException::withMessages([
                'email' => $suspiciousError,
            ]);
        }

        // 7. Criar conta em estado PENDENTE (não ativa, aguardando aprovação do Admin/Tech)
        User::ensureRegistrationColumnsExist();
        $user = User::create([
            'name'                => $request->name,
            'email'               => $normalizedEmail,
            'phone'               => $request->filled('phone') ? trim($request->phone) : null,
            'password'            => Hash::make($request->password),
            'is_active'           => false,
            'registration_status' => 'pending',
        ]);

        if (class_exists(\Spatie\Permission\Models\Role::class)) {
            $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'aluno']);
            $user->assignRole($role);
        }

        // 8. Registar notificação no CRM/Leads para análise imediata da equipa Admin/Tech
        try {
            Lead::create([
                'name'    => $user->name,
                'email'   => $user->email,
                'phone'   => $user->phone ?: 'Não informado',
                'message' => "INSCRIÇÃO ONLINE PENDENTE\n"
                    . "Utilizador ID: #{$user->id}\n"
                    . "Nome: {$user->name}\n"
                    . "E-mail: {$user->email}\n"
                    . "Telefone: " . ($user->phone ?: 'Não informado') . "\n"
                    . "IP: " . $request->ip() . "\n"
                    . "Estado: A aguardar aprovação em Clientes / Alunos.",
                'status'  => 'new',
            ]);
        } catch (\Throwable $e) {
            // Não impede a conclusão do pedido de inscrição
        }

        // 9. Registar auditoria
        try {
            activity('utilizadores')
                ->withProperties([
                    'ip'      => $request->ip(),
                    'user_id' => $user->id,
                    'email'   => $user->email,
                ])
                ->log('Nova inscrição online pendente de aprovação: ' . $user->name . ' (' . $user->email . ')');
        } catch (\Throwable $e) {
        }

        // 10. Notificar por e-mail o candidato para aguardar feedback (se SMTP estiver configurado)
        try {
            Mail::raw(
                "Olá {$user->name},\n\n"
                . "Recebemos o seu pedido de inscrição online na ASoftMedia.\n"
                . "A nossa equipa irá analisar os seus dados e enviar-lhe um feedback assim que a conta for aprovada.\n\n"
                . "Por favor, aguarde a confirmação antes de iniciar sessão.\n\n"
                . "Cumprimentos,\nEquipa ASoftMedia",
                function ($msg) use ($user) {
                    $msg->to($user->email, $user->name)
                        ->subject('ASoftMedia - Inscrição recebida (Aguarde o nosso feedback)');
                }
            );
        } catch (\Throwable $e) {
            // Falha silenciosa caso o servidor de e-mail não esteja configurado
        }

        // 11. Não autenticar automaticamente — redirecionar com notificação para aguardar feedback
        return redirect()->route('login')->with(
            'registration_pending',
            'Inscrição enviada com sucesso! O seu pedido encontra-se em análise pela nossa equipa. Por favor, aguarde o nosso feedback antes de aceder à plataforma.'
        );
    }
}
