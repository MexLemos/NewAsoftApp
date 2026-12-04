<x-guest-layout>
    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div class="text-center mb-4">
            <h3 class="fw-bold text-dark">Pedido de Inscrição</h3>
            <p class="text-muted small">Preencha os dados abaixo. Após o envio, a nossa equipa analisará o seu registo e enviará o feedback.</p>
        </div>

        <div class="alert alert-info border-0 rounded-3 small py-2 mb-3">
            <i class="fa-solid fa-shield-halved me-1"></i>
            Por motivos de segurança, todas as inscrições online passam por verificação antes da ativação da conta.
        </div>

        {{-- Anti-bot honeypot fields & timestamp token (hidden from real users) --}}
        <input type="hidden" name="_reg_ts" value="{{ $regToken ?? '' }}">
        <div style="position: absolute; left: -9999px; top: -9999px; opacity: 0; pointer-events: none;" aria-hidden="true">
            <label for="website_reg_hp">Leave blank</label>
            <input type="text" name="website_reg_hp" id="website_reg_hp" tabindex="-1" autocomplete="off">
            <label for="company_fax_hp">Fax</label>
            <input type="text" name="company_fax_hp" id="company_fax_hp" tabindex="-1" autocomplete="off">
        </div>

        <div class="mb-3">
            <label for="name" class="form-label fw-bold small text-muted">Nome Completo</label>
            <input id="name" type="text" class="form-control @error('name') is-invalid @enderror" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
            @error('name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="email" class="form-label fw-bold small text-muted">E-mail (Único e válido)</label>
            <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required autocomplete="username">
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="phone" class="form-label fw-bold small text-muted">Telefone / WhatsApp (Opcional)</label>
            <input id="phone" type="text" class="form-control @error('phone') is-invalid @enderror" name="phone" value="{{ old('phone') }}" placeholder="+244 9..." autocomplete="tel">
            @error('phone')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label fw-bold small text-muted">Senha</label>
            <input id="password" type="password" class="form-control @error('password') is-invalid @enderror" name="password" required autocomplete="new-password">
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password_confirmation" class="form-label fw-bold small text-muted">Confirmar Senha</label>
            <input id="password_confirmation" type="password" class="form-control" name="password_confirmation" required autocomplete="new-password">
        </div>

        {{-- Desafio de Segurança Anti-Bot --}}
        <div class="mb-4 p-3 rounded-3 bg-light border">
            <label for="security_answer" class="form-label fw-bold small text-dark mb-1">
                <i class="fa-solid fa-robot me-1 text-primary"></i> Verificação de Segurança: Quanto é <span class="badge bg-primary fs-6">{{ $captchaQuestion ?? '' }}</span> ?
            </label>
            <input id="security_answer" type="number" inputmode="numeric" class="form-control @error('security_answer') is-invalid @enderror" name="security_answer" placeholder="Digite o resultado da soma" required autocomplete="off">
            @error('security_answer')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-4 form-check text-start">
            <input type="checkbox" class="form-check-input" id="consentCheckReg" required>
            <label class="form-check-label small text-muted" for="consentCheckReg" style="line-height: 1.4; font-size: 0.8rem;">
                Declaro que concordo com a recolha e tratamento dos meus dados (Lei n.º 22/11 de Angola) para efeitos de gestão da conta, emissão de certificados e aceito a eventual captação de imagens em formações presenciais.
            </label>
        </div>

        <div class="d-grid mb-4">
            <button type="submit" class="btn btn-brand btn-lg">Enviar Pedido de Inscrição</button>
        </div>

        <div class="text-center small text-muted">
            Já tem uma conta? 
            <a href="{{ route('login') }}" class="text-decoration-none" style="color: var(--asoft-primary); font-weight: 700;">Entrar</a>
        </div>
    </form>
</x-guest-layout>
