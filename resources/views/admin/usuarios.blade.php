@extends('layouts.admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h2 class="h3 mb-1 fw-bold">Clientes e Alunos</h2>
        <p class="text-muted mb-0">Gestão de clientes finais, empresas e aprovação de inscrições online.</p>
    </div>
    <div class="d-flex gap-2 align-items-center">
        <x-export-buttons list="alunos" />
        @hasanyrole('admin|tech')
        <button type="button" class="btn btn-primary fw-bold" style="background-color: var(--asoft-primary); border: none;" data-bs-toggle="modal" data-bs-target="#modalUsuario">
            <i class="fa-solid fa-user-plus me-1"></i> Novo Cliente/Aluno
        </button>
        @endhasanyrole
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show shadow-sm border-0" role="alert">
        <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

{{-- Painel de Inscrições Online Pendentes de Aprovação --}}
@if(isset($pendingUsers) && $pendingUsers->isNotEmpty())
<div class="card border-warning border-2 shadow-sm rounded-4 mb-4">
    <div class="card-header bg-warning bg-opacity-10 border-bottom-0 pt-3 pb-2 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h5 class="fw-bold mb-0 text-dark">
                <i class="fa-solid fa-user-clock text-warning me-2"></i>
                Inscrições Online Pendentes de Análise
                <span class="badge bg-warning text-dark ms-1">{{ $pendingUsers->count() }}</span>
            </h5>
            <small class="text-muted">Analise os pedidos abaixo e escolha avançar a inscrição (aprovar) ou recusar.</small>
        </div>
    </div>
    <div class="card-body px-0 pb-0 pt-2">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Candidato</th>
                        <th>Email</th>
                        <th>Telefone</th>
                        <th>Data do Pedido</th>
                        <th class="text-end pe-4">Decisão</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pendingUsers as $pending)
                    <tr>
                        <td class="ps-4 fw-semibold">{{ $pending->name }}</td>
                        <td class="text-muted">{{ $pending->email ?: 'Sem email' }}</td>
                        <td class="text-muted">{{ $pending->phone ?: 'N/D' }}</td>
                        <td class="text-muted small">
                            {{ $pending->created_at->format('d/m/Y H:i') }}
                            <span class="d-block opacity-75">{{ $pending->created_at->diffForHumans() }}</span>
                        </td>
                        <td class="text-end pe-4">
                            <form action="{{ route('admin.usuarios.approve', $pending->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Aprovar e avançar a inscrição de {{ addslashes($pending->name) }}?')">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-success fw-bold">
                                    <i class="fa-solid fa-check me-1"></i> Avançar / Aprovar
                                </button>
                            </form>
                            <form action="{{ route('admin.usuarios.reject', $pending->id) }}" method="POST" class="d-inline ms-1" onsubmit="return confirm('Recusar o pedido de inscrição de {{ addslashes($pending->name) }}?')">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-danger fw-bold">
                                    <i class="fa-solid fa-xmark me-1"></i> Recusar
                                </button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body px-0 pb-0">
        <div class="px-4 pt-3 mb-3">
            <form method="GET" action="{{ route('admin.usuarios') }}" class="row g-2 align-items-center">
                <div class="col-12 col-md-5">
                    <input type="text" name="search" class="form-control" placeholder="Pesquisar por nome, email ou telefone..." value="{{ request('search') }}" />
                </div>
                <div class="col-6 col-md-3">
                    <select name="role" class="form-select">
                        <option value="">Todos os Tipos / Funções</option>
                        <option value="aluno" {{ request('role') === 'aluno' ? 'selected' : '' }}>Aluno</option>
                        <option value="cliente" {{ request('role') === 'cliente' ? 'selected' : '' }}>Cliente</option>
                        <option value="empresa" {{ request('role') === 'empresa' ? 'selected' : '' }}>Empresa (B2B)</option>
                        <option value="sem_funcao" {{ request('role') === 'sem_funcao' ? 'selected' : '' }}>Sem Função</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <select name="status" class="form-select">
                        <option value="">Todos os Estados</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Ativos</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Em Análise</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inativos</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Recusados</option>
                    </select>
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100" style="background-color: var(--asoft-primary); border: none;">Filtrar</button>
                    @if(request('search') || request('role') || request('status') || request('sort'))
                        <a href="{{ route('admin.usuarios') }}" class="btn btn-light" title="Limpar filtros"><i class="fa-solid fa-rotate-left"></i></a>
                    @endif
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        @php
                            $dir = request('dir') === 'asc' ? 'desc' : 'asc';
                        @endphp
                        <th class="ps-4"><a href="{{ request()->fullUrlWithQuery(['sort' => 'name', 'dir' => $dir, 'page' => 1]) }}" class="text-decoration-none text-dark">Nome</a></th>
                        <th><a href="{{ request()->fullUrlWithQuery(['sort' => 'email', 'dir' => $dir, 'page' => 1]) }}" class="text-decoration-none text-dark">Email</a></th>
                        <th>Telefone</th>
                        <th>Função</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                    @php
                        $role = class_exists(\Spatie\Permission\Models\Role::class) && method_exists($user, 'getRoleNames')
                                ? ($user->getRoleNames()->first() ?? 'aluno')
                                : 'aluno';
                        $regStatus = $user->registration_status ?? 'approved';
                    @endphp
                    <tr class="{{ !($user->is_active ?? true) ? 'opacity-75' : '' }}">
                        <td class="ps-4 fw-medium">{{ $user->name }}</td>
                        <td class="text-muted">
                            @if($user->email)
                                {{ $user->email }}
                            @else
                                <span class="badge bg-light text-muted border fw-normal">Sem email</span>
                            @endif
                        </td>
                        <td class="text-muted small">{{ $user->phone ?: '—' }}</td>
                        <td>
                            @if(strtolower($role) === 'admin')
                                <span class="badge bg-primary bg-opacity-10 text-primary">Admin</span>
                            @elseif(strtolower($role) === 'empresa')
                                <span class="badge bg-info bg-opacity-10 text-info">Empresa</span>
                            @elseif(strtolower($role) === 'cliente')
                                <span class="badge bg-primary bg-opacity-10 text-primary">Cliente</span>
                            @else
                                <span class="badge bg-secondary bg-opacity-10 text-secondary">{{ ucfirst($role) }}</span>
                            @endif
                        </td>
                        <td>
                            @if($regStatus === 'pending')
                                <span class="badge bg-warning text-dark">Em Análise</span>
                            @elseif($regStatus === 'rejected')
                                <span class="badge bg-dark">Recusado</span>
                            @elseif($user->is_active ?? true)
                                <span class="badge bg-success">Ativo</span>
                            @else
                                <span class="badge bg-danger">Inativo</span>
                            @endif
                        </td>
                        <td class="text-end pe-4">
                            @if($regStatus === 'pending')
                                <form action="{{ route('admin.usuarios.approve', $user->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Aprovar a inscrição de {{ addslashes($user->name) }}?')">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success" title="Aprovar Inscrição"><i class="fa-solid fa-check"></i></button>
                                </form>
                                <form action="{{ route('admin.usuarios.reject', $user->id) }}" method="POST" class="d-inline ms-1" onsubmit="return confirm('Recusar a inscrição de {{ addslashes($user->name) }}?')">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Recusar Inscrição"><i class="fa-solid fa-xmark"></i></button>
                                </form>
                            @endif

                            @hasrole('admin')
                            <button type="button" class="btn btn-sm btn-outline-primary ms-1" data-bs-toggle="modal" data-bs-target="#modalCertificado{{ $user->id }}" title="Emitir Certificado"><i class="fa-solid fa-certificate"></i></button>
                            @endhasrole

                            <button type="button" class="btn btn-sm btn-light ms-1" data-bs-toggle="modal" data-bs-target="#modalEditUsuario{{ $user->id }}" title="Editar"><i class="fa-solid fa-pen"></i></button>

                            @hasrole('admin')
                            @if($user->id !== auth()->id())
                            <form action="{{ route('admin.usuarios.destroy', $user->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Tem a certeza que deseja eliminar o utilizador {{ addslashes($user->name) }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger ms-1" title="Eliminar"><i class="fa-solid fa-trash"></i></button>
                            </form>
                            @endif
                            @endhasrole
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            Nenhum cliente ou aluno encontrado com os filtros selecionados.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Rodapé de Paginação (10 por página) --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 px-4 py-3 border-top">
            <div class="small text-muted">
                @if($users->total() > 0)
                    A mostrar <b>{{ $users->firstItem() }}</b> a <b>{{ $users->lastItem() }}</b> de <b>{{ $users->total() }}</b> registos
                @else
                    0 registos encontrados
                @endif
            </div>
            <div>
                {{ $users->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
</div>

{{-- Modais Editar e Certificado (Fora da tabela para evitar conflitos de DOM/z-index) --}}
@php $allCourses = \App\Models\Course::latest()->get(); @endphp
@foreach($users as $user)
@php
    $role = class_exists(\Spatie\Permission\Models\Role::class) && method_exists($user, 'getRoleNames')
            ? strtolower($user->getRoleNames()->first() ?? 'aluno')
            : 'aluno';
@endphp
<!-- Modal Editar Usuário -->
<div class="modal fade" id="modalEditUsuario{{ $user->id }}" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold">Editar Usuário</h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form action="{{ route('admin.usuarios.update', $user->id) }}" method="POST" id="formEditUsuario{{ $user->id }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label text-muted small fw-bold">Nome Completo</label>
                            <input type="text" name="name" class="form-control" value="{{ $user->name }}" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label text-muted small fw-bold">Email (Opcional para alunos/clientes)</label>
                            <input type="email" name="email" class="form-control" value="{{ $user->email }}" placeholder="Opcional">
                        </div>
                        <div class="col-12">
                            <label class="form-label text-muted small fw-bold">Contacto (Telefone)</label>
                            <input type="text" name="phone" class="form-control" value="{{ $user->phone }}" placeholder="+244 9...">
                        </div>
                        <div class="col-12">
                            <label class="form-label text-muted small fw-bold">Perfil de Acesso (Role)</label>
                            <select name="role" class="form-select fw-medium" required>
                                <option value="aluno" {{ $role === 'aluno' ? 'selected' : '' }}>Aluno</option>
                                <option value="cliente" {{ $role === 'cliente' ? 'selected' : '' }}>Cliente Individual</option>
                                <option value="empresa" {{ $role === 'empresa' ? 'selected' : '' }}>Cliente Empresa (B2B)</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label text-muted small fw-bold">Nova Senha (deixe em branco para não alterar)</label>
                            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror">
                            @error('password')<div class="invalid-feedback fw-bold">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 mt-2">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" name="is_active" id="isActiveSwitch{{ $user->id }}" {{ ($user->is_active ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label fw-bold text-muted small" for="isActiveSwitch{{ $user->id }}">Conta Ativa</label>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top-0 pt-0 pe-4 pb-4">
                <button type="button" class="btn btn-light fw-bold" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" form="formEditUsuario{{ $user->id }}" class="btn btn-primary fw-bold" style="background-color: var(--asoft-primary); border: none;">Guardar Alterações</button>
            </div>
        </div>
    </div>
</div>

@hasrole('admin')
<!-- Modal Emitir Certificado -->
<div class="modal fade" id="modalCertificado{{ $user->id }}" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold">Emitir Certificado Manual</h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-info border-0 rounded-3 small">
                    <i class="fa-solid fa-circle-info me-1"></i>
                    Selecione o curso para o qual deseja gerar o certificado de <b>{{ $user->name }}</b>. O aluno não precisa ter comprado online, a geração é imediata.
                </div>
                <form action="{{ route('admin.certificados.emitir', $user->id) }}" method="GET" id="formCert{{ $user->id }}" target="_blank">
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Selecione o Curso</label>
                        <select name="course_id" class="form-select" required>
                            <option value="" disabled selected>Escolha um curso...</option>
                            @foreach($allCourses as $c)
                                <option value="{{ $c->id }}">{{ $c->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top-0 pt-0 pe-4 pb-4">
                <button type="button" class="btn btn-light fw-bold" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" form="formCert{{ $user->id }}" class="btn btn-primary fw-bold" style="background-color: var(--asoft-primary); border: none;"><i class="fa-solid fa-download me-1"></i> Gerar e Baixar PDF</button>
            </div>
        </div>
    </div>
</div>
@endhasrole
@endforeach

<!-- Modal Adicionar Usuário (Admin e Tech) -->
@hasanyrole('admin|tech')
<div class="modal fade" id="modalUsuario" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold">Adicionar Novo Cliente / Aluno</h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form action="{{ route('admin.usuarios.store') }}" method="POST" id="formUsuario">
                    @csrf
                    <div class="row g-3">
                        <input type="hidden" name="action_type" value="create">
                        <div class="col-12">
                            <label class="form-label text-muted small fw-bold">Nome Completo</label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required>
                            @error('name')<div class="invalid-feedback fw-bold">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label text-muted small fw-bold">Email (Opcional)</label>
                            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="Deixe em branco caso o aluno não possua email">
                            @error('email')<div class="invalid-feedback fw-bold">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label text-muted small fw-bold">Perfil de Acesso (Role)</label>
                            <select name="role" class="form-select fw-medium" required>
                                <option value="aluno" {{ old('role', 'aluno') === 'aluno' ? 'selected' : '' }}>Aluno</option>
                                <option value="cliente" {{ old('role') === 'cliente' ? 'selected' : '' }}>Cliente Individual</option>
                                <option value="empresa" {{ old('role') === 'empresa' ? 'selected' : '' }}>Cliente Empresa (B2B)</option>
                            </select>
                            @error('role')<div class="invalid-feedback fw-bold">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label text-muted small fw-bold">Contacto (Telefone)</label>
                            <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone') }}" placeholder="+244 9...">
                            @error('phone')<div class="invalid-feedback fw-bold">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <div class="alert alert-info border-0 rounded-3 small mb-0">
                                <i class="fa-solid fa-key me-1"></i> A senha padrão será definida automaticamente como <b>1a2b3c4d</b>. O sistema forçará a troca no primeiro login.
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top-0 pt-0 pe-4 pb-4">
                <button type="button" class="btn btn-light fw-bold" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" form="formUsuario" class="btn btn-primary fw-bold" style="background-color: var(--asoft-primary); border: none;">Criar Usuário</button>
            </div>
        </div>
    </div>
</div>
@endhasanyrole

@if($errors->any() && old('action_type') == 'create')
<script>
    document.addEventListener("DOMContentLoaded", function() {
        var myModal = new bootstrap.Modal(document.getElementById('modalUsuario'));
        myModal.show();
    });
</script>
@endif
@endsection
