@extends('layouts.admin')

@section('content')
@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 mb-3" role="alert">
        <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-warning alert-dismissible fade show shadow-sm border-0 mb-3" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<form action="{{ route('admin.configuracoes.update') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h3 mb-1 fw-bold">Configurações</h2>
            <p class="text-muted mb-0">Gerencie as definições globais da plataforma.</p>
        </div>
        <button type="submit" class="btn btn-primary fw-bold" style="background-color: var(--asoft-primary); border: none;">
            <i class="fa-solid fa-save me-1"></i> Salvar Alterações
        </button>
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-transparent border-bottom-0 pt-4 pb-0 px-4">
                    <h5 class="fw-bold mb-0">Informações da Empresa</h5>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label text-muted small fw-bold">Nome da Empresa</label>
                            <input type="text" name="company_name" class="form-control" value="{{ $settingsData['company_name'] ?? 'ASoftMedia' }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small fw-bold">Email de Contacto</label>
                            <input type="email" name="contact_email" class="form-control" value="{{ $settingsData['contact_email'] ?? 'geral@asoftmedia.com' }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label text-muted small fw-bold">Endereço</label>
                            <input type="text" name="address" class="form-control" value="{{ $settingsData['address'] ?? 'Rua Principal, Luanda, Angola' }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-transparent border-bottom-0 pt-4 pb-0 px-4">
                    <h5 class="fw-bold mb-0">Redes Sociais</h5>
                </div>
                <div class="card-body p-4">
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold"><i class="fa-brands fa-facebook text-primary me-1"></i> Facebook</label>
                        <input type="url" name="facebook" class="form-control" value="{{ $settingsData['facebook'] ?? 'https://facebook.com/asoftmedia' }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold"><i class="fa-brands fa-instagram text-danger me-1"></i> Instagram</label>
                        <input type="url" name="instagram" class="form-control" value="{{ $settingsData['instagram'] ?? 'https://instagram.com/asoftmedia' }}">
                    </div>
                </div>
            </div>

            <!-- Gateway de SMS (Confirmação de Pagamentos) -->
            <div class="card border-0 shadow-sm rounded-4 mt-4">
                <div class="card-header bg-transparent border-bottom-0 pt-4 pb-0 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h5 class="fw-bold mb-0"><i class="fa-solid fa-comment-sms text-primary me-2"></i>Gateway de SMS (Confirmação de Pagamentos)</h5>
                        <p class="text-muted small mb-0">Configure o envio automático de SMS para o cliente após confirmação de pagamento.</p>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill fw-bold" data-bs-toggle="modal" data-bs-target="#modalTestSms">
                        <i class="fa-solid fa-paper-plane me-1"></i> Testar SMS
                    </button>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label text-muted small fw-bold">Provedor de SMS</label>
                            @php $smsProv = $settingsData['sms_provider'] ?? 'smsgate'; @endphp
                            <select name="sms_provider" id="sms_provider_select" class="form-select">
                                <option value="smsgate" {{ $smsProv === 'smsgate' ? 'selected' : '' }}>SMSGate Android (Grátis via Telemóvel — Recomendado)</option>
                                <option value="traccar" {{ $smsProv === 'traccar' ? 'selected' : '' }}>Traccar SMS Gateway (Android — Grátis)</option>
                                <option value="telcosms" {{ $smsProv === 'telcosms' ? 'selected' : '' }}>TelcoSMS (Angola)</option>
                                <option value="twilio" {{ $smsProv === 'twilio' ? 'selected' : '' }}>Twilio</option>
                                <option value="custom_http" {{ $smsProv === 'custom_http' ? 'selected' : '' }}>API HTTP Personalizada</option>
                                <option value="log" {{ $smsProv === 'log' ? 'selected' : '' }}>Modo Simulação / Log (Sem envio externo)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small fw-bold">Remetente / Sender ID</label>
                            <input type="text" name="sms_sender" class="form-control" value="{{ $settingsData['sms_sender'] ?? 'ASoftMedia' }}" placeholder="Ex: ASoftMedia ou +1...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small fw-bold" id="label_sms_api_key">Utilizador / API Key / Token</label>
                            <input type="text" name="sms_api_key" class="form-control" value="{{ $settingsData['sms_api_key'] ?? '' }}" placeholder="Username (SMSGate) ou Token (Traccar/TelcoSMS)">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small fw-bold" id="label_sms_api_secret">Password / Auth Token</label>
                            <input type="password" name="sms_api_secret" class="form-control" value="{{ $settingsData['sms_api_secret'] ?? '' }}" placeholder="Password (SMSGate) ou Auth Token (Twilio)">
                        </div>
                        <div class="col-12">
                            <label class="form-label text-muted small fw-bold">Endpoint URL (Deixe vazio para usar o servidor Cloud gratuito padrão)</label>
                            <input type="url" name="sms_api_url" class="form-control" value="{{ $settingsData['sms_api_url'] ?? '' }}" placeholder="SMSGate padrão: https://api.sms-gate.app/3rdparty/v1/message | Traccar padrão: https://www.traccar.org/sms/">
                        </div>
                        <div class="col-12">
                            <div class="alert alert-info border-0 rounded-3 small mb-0 py-2">
                                <i class="fa-solid fa-mobile-screen-button me-1"></i>
                                <strong>Como usar grátis com telemóvel Android (SIM Unitel/Africell):</strong><br>
                                1. Instale a app gratuita <b>SMSGate (Android SMS Gateway)</b> ou <b>Traccar SMS Gateway</b> no telemóvel da empresa.<br>
                                2. No <b>SMSGate</b>: ative <i>Cloud Server</i>, copie o <b>Username</b> para <i>Utilizador / API Key</i> e a <b>Password</b> para <i>Password / Auth Token</i> (deixe o URL em branco).<br>
                                3. No <b>Traccar SMS Gateway</b>: copie a <b>API Key</b> para <i>Utilizador / API Key</i> (deixe o URL em branco para usar Cloud).<br>
                                4. Clique em <b>Salvar Alterações</b> e use o botão <b>Testar SMS</b> acima.
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label text-muted small fw-bold">Modelo da Mensagem de Confirmação</label>
                            <textarea name="sms_payment_template" class="form-control" rows="2">{{ $settingsData['sms_payment_template'] ?? '{empresa}: Ola {nome}, confirmamos o seu pagamento de {valor} Kz referente a {item} (Ref: {referencia}). Obrigado!' }}</textarea>
                            <small class="text-muted">Variáveis disponíveis: <code>{empresa}</code>, <code>{nome}</code>, <code>{valor}</code>, <code>{item}</code>, <code>{referencia}</code>, <code>{data}</code>.</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Banners da Home -->
            <div class="card border-0 shadow-sm rounded-4 mt-4">
                <div class="card-header bg-transparent border-bottom-0 pt-4 pb-0 px-4">
                    <h5 class="fw-bold mb-0">Banners da Página Inicial</h5>
                    <p class="text-muted small">Altere as imagens e os textos do carrossel principal.</p>
                </div>
                <div class="card-body p-4">
                    <ul class="nav nav-pills mb-3" id="pills-tab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="pills-banner1-tab" data-bs-toggle="pill" data-bs-target="#pills-banner1" type="button" role="tab">Banner 1</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="pills-banner2-tab" data-bs-toggle="pill" data-bs-target="#pills-banner2" type="button" role="tab">Banner 2</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="pills-banner3-tab" data-bs-toggle="pill" data-bs-target="#pills-banner3" type="button" role="tab">Banner 3</button>
                        </li>
                    </ul>
                    <div class="tab-content" id="pills-tabContent">
                        @for($i=1; $i<=3; $i++)
                        <div class="tab-pane fade {{ $i == 1 ? 'show active' : '' }}" id="pills-banner{{$i}}" role="tabpanel">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label text-muted small fw-bold">Título Principal</label>
                                    <input type="text" name="banner_{{$i}}_title" class="form-control" value="{{ $settingsData['banner_'.$i.'_title'] ?? '' }}" placeholder="Ex: Transforme a sua carreira">
                                    <small class="text-muted">Pode usar tags HTML como &lt;span style="color: var(--asoft-accent);"&gt;texto&lt;/span&gt; ou &lt;br&gt;.</small>
                                </div>
                                <div class="col-12">
                                    <label class="form-label text-muted small fw-bold">Subtítulo (Apenas no Banner 1 normalmente)</label>
                                    <input type="text" name="banner_{{$i}}_subtitle" class="form-control" value="{{ $settingsData['banner_'.$i.'_subtitle'] ?? '' }}">
                                </div>
                                <div class="col-12">
                                    <label class="form-label text-muted small fw-bold">Descrição</label>
                                    <textarea name="banner_{{$i}}_desc" class="form-control" rows="2">{{ $settingsData['banner_'.$i.'_desc'] ?? '' }}</textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label text-muted small fw-bold">Imagem de Fundo</label>
                                    <input type="file" name="banner_{{$i}}_img" class="form-control" accept="image/*">
                                    @if(isset($settingsData['banner_'.$i.'_img']))
                                        <div class="mt-2">
                                            <img src="{{ asset('storage/' . $settingsData['banner_'.$i.'_img']) }}" class="img-thumbnail" style="max-height: 100px;">
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @endfor
                    </div>
                </div>
            </div>

            <!-- Secção Sobre -->
            <div class="card border-0 shadow-sm rounded-4 mt-4">
                <div class="card-header bg-transparent border-bottom-0 pt-4 pb-0 px-4">
                    <h5 class="fw-bold mb-0">Secção "Sobre a ASOFTMEDIA"</h5>
                    <p class="text-muted small">Altere o texto de apresentação e a imagem associada.</p>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label text-muted small fw-bold">Texto Principal</label>
                            <textarea name="about_text" class="form-control" rows="6">{{ $settingsData['about_text'] ?? "A ASOFTMEDIA é uma empresa de tecnologia fundada em 2018, com o objetivo de desenvolver soluções em software e proporcionar a digitalização de empresas. Com uma equipa qualificada, oferece serviços de desenvolvimento de software sob medida para empresas de todos os tamanhos.\n\nAlém disso, oferece serviços de consultoria em tecnologia, implementação de soluções e gerenciamento de ambientes de T.I. das pequenas e médias empresas, ajudando a garantir continuidade, produtividade e redução de custos." }}</textarea>
                            <small class="text-muted">Use quebras de linha para formar novos parágrafos.</small>
                        </div>
                        <div class="col-12">
                            <label class="form-label text-muted small fw-bold">Imagem Ilustrativa</label>
                            <input type="file" name="about_img" class="form-control" accept="image/*">
                            @if(isset($settingsData['about_img']))
                                <div class="mt-2">
                                    <img src="{{ asset('storage/' . $settingsData['about_img']) }}" class="img-thumbnail" style="max-height: 100px;">
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-transparent border-bottom-0 pt-4 pb-0 px-4">
                    <h5 class="fw-bold mb-0">Aparência</h5>
                </div>
                <div class="card-body p-4">
                    <div class="mb-4 text-center">
                        <img src="{{ asset('images/logo.png') }}" alt="Logo" class="img-fluid rounded p-3 bg-light mb-2" style="max-height: 100px;">
                        <button type="button" class="btn btn-sm btn-outline-secondary d-block w-100">Alterar Logotipo</button>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="maintenanceMode">
                        <label class="form-check-label text-muted fw-bold" for="maintenanceMode">Modo de Manutenção</label>
                    </div>
                </div>
            </div>
            
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-transparent border-bottom-0 pt-4 pb-0 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">Parceiros</h5>
                    <button type="button" class="btn btn-sm btn-light text-primary fw-bold" data-bs-toggle="modal" data-bs-target="#modalAddPartner">
                        <i class="fa-solid fa-plus"></i> Novo
                    </button>
                </div>
                <div class="card-body p-4">
                    <div class="list-group list-group-flush mb-0">
                        @foreach($partners as $partner)
                            <div class="list-group-item px-0 d-flex justify-content-between align-items-center border-bottom-0 mb-2 rounded bg-light p-2">
                                <div class="d-flex align-items-center">
                                    <div class="bg-white rounded p-1 shadow-sm me-3 d-flex justify-content-center align-items-center" style="width: 50px; height: 40px;">
                                        @if($partner->logo_url)
                                            <img src="{{ asset('storage/' . $partner->logo_url) }}" alt="Logo" class="img-fluid" style="max-height: 30px; object-fit: contain;">
                                        @else
                                            <i class="fa-solid fa-image text-muted"></i>
                                        @endif
                                    </div>
                                    <div>
                                        <h6 class="mb-0 fw-bold fs-6">{{ $partner->name }}</h6>
                                    </div>
                                </div>
                                <div>
                                    <button type="button" class="btn btn-sm btn-outline-secondary border-0 me-1" data-bs-toggle="modal" data-bs-target="#editPartnerModal{{ $partner->id }}">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger border-0" onclick="event.preventDefault(); if(confirm('Remover parceiro?')) document.getElementById('delete-partner-{{ $partner->id }}').submit();">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                        @if($partners->isEmpty())
                            <div class="text-center text-muted small py-3">Nenhum parceiro cadastrado.</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

@foreach($partners as $partner)
    <form id="delete-partner-{{ $partner->id }}" action="{{ route('admin.parceiros.destroy', $partner->id) }}" method="POST" class="d-none">
        @csrf
        @method('DELETE')
    </form>
@endforeach

<!-- Modal Novo Parceiro -->
<div class="modal fade" id="modalAddPartner" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold">Adicionar Parceiro</h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form id="formAddPartner" action="{{ route('admin.parceiros.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Nome do Parceiro</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Logotipo da Marca</label>
                        <input type="file" name="logo" class="form-control" accept="image/*" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Website (Opcional)</label>
                        <input type="url" name="website_url" class="form-control" placeholder="https://...">
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top-0 pt-0 pe-4 pb-4">
                <button type="button" class="btn btn-light fw-bold" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" form="formAddPartner" class="btn btn-primary fw-bold" style="background-color: var(--asoft-primary); border: none;">Salvar Parceiro</button>
            </div>
        </div>
    </div>
</div>

@foreach($partners as $partner)
<!-- Modal Editar Parceiro -->
<div class="modal fade" id="editPartnerModal{{ $partner->id }}" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold">Editar Parceiro</h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form id="formEditPartner{{ $partner->id }}" action="{{ route('admin.parceiros.update', $partner->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Nome do Parceiro</label>
                        <input type="text" name="name" class="form-control" value="{{ $partner->name }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Logotipo da Marca</label>
                        <input type="file" name="logo" class="form-control" accept="image/*">
                        <small class="text-muted mt-1 d-block">Deixe vazio para manter o logótipo atual.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Website (Opcional)</label>
                        <input type="url" name="website_url" class="form-control" value="{{ $partner->website_url }}" placeholder="https://...">
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top-0 pt-0 pe-4 pb-4">
                <button type="button" class="btn btn-light fw-bold" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" form="formEditPartner{{ $partner->id }}" class="btn btn-primary fw-bold" style="background-color: var(--asoft-primary); border: none;">Atualizar Parceiro</button>
            </div>
        </div>
    </div>
</div>
@endforeach

<!-- Modal Testar Envio de SMS -->
<div class="modal fade" id="modalTestSms" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-comment-sms text-primary me-2"></i>Testar Envio de SMS</h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form id="formTestSms" action="{{ route('admin.configuracoes.test_sms') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Número de Telefone de Destino</label>
                        <input type="text" name="test_phone" class="form-control" placeholder="Ex: 923456789 ou +244923456789" required>
                        <small class="text-muted">Lembre-se de clicar em "Salvar Alterações" antes de testar caso tenha acabado de preencher as credenciais.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Mensagem de Teste (Opcional)</label>
                        <textarea name="test_message" class="form-control" rows="2" placeholder="ASoftMedia: Teste de envio de SMS configurado com sucesso!"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top-0 pt-0 pe-4 pb-4">
                <button type="button" class="btn btn-light fw-bold" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" form="formTestSms" class="btn btn-primary fw-bold" style="background-color: var(--asoft-primary); border: none;">
                    <i class="fa-solid fa-paper-plane me-1"></i> Enviar SMS de Teste
                </button>
            </div>
        </div>
    </div>
</div>

@endsection
