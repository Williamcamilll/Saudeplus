<form method="post" class="form-grid patient-form" data-address-form>
    <?= csrf_field() ?>

    <label class="field field-full">
        <span>Nome completo *</span>
        <input name="nome" required value="<?= e($form['nome']) ?>" placeholder="Ex.: Maria da Silva">
    </label>

    <label class="field">
        <span>CPF</span>
        <input name="cpf" value="<?= e($form['cpf']) ?>" placeholder="000.000.000-00">
    </label>

    <label class="field">
        <span>Cartao Nacional de Saude</span>
        <input name="cns" value="<?= e($form['cns']) ?>" placeholder="Numero do CNS">
    </label>

    <label class="field">
        <span>Data de nascimento</span>
        <input type="date" name="data_nascimento" value="<?= e($form['data_nascimento']) ?>">
    </label>

    <label class="field">
        <span>Sexo</span>
        <select name="sexo">
            <option value="">Nao informado</option>
            <?php foreach (['Feminino', 'Masculino', 'Outro'] as $sexo): ?>
                <option value="<?= e($sexo) ?>" <?= $form['sexo'] === $sexo ? 'selected' : '' ?>><?= e($sexo) ?></option>
            <?php endforeach; ?>
        </select>
    </label>

    <label class="field">
        <span>Telefone</span>
        <input name="telefone" value="<?= e($form['telefone']) ?>" placeholder="(00) 00000-0000">
    </label>

    <label class="field">
        <span>Email</span>
        <input type="email" name="email" value="<?= e($form['email']) ?>" placeholder="paciente@email.com">
    </label>

    <label class="field">
        <span>CEP</span>
        <div class="field-action">
            <input name="cep" inputmode="numeric" maxlength="9" value="<?= e($form['cep']) ?>" placeholder="00000-000" data-cep>
            <button class="icon-button" type="button" data-cep-search aria-label="Consultar CEP" title="Consultar CEP">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            </button>
        </div>
        <small data-cep-status>Digite o CEP para preencher o endereco.</small>
    </label>

    <label class="field">
        <span>Logradouro</span>
        <input name="logradouro" value="<?= e($form['logradouro']) ?>" placeholder="Rua, avenida ou travessa" data-address-street>
    </label>

    <label class="field">
        <span>Bairro</span>
        <input name="bairro" value="<?= e($form['bairro']) ?>" data-address-neighborhood>
    </label>

    <label class="field">
        <span>Numero</span>
        <input name="numero" value="<?= e($form['numero']) ?>" placeholder="Numero ou S/N">
    </label>

    <label class="field field-full">
        <span>Complemento</span>
        <input name="complemento" value="<?= e($form['complemento']) ?>" placeholder="Bloco, sala, referencia">
    </label>

    <label class="field">
        <span>Cidade</span>
        <input name="cidade" value="<?= e($form['cidade']) ?>" data-address-city>
    </label>

    <label class="field">
        <span>UF</span>
        <input name="uf" maxlength="2" value="<?= e($form['uf']) ?>" placeholder="SP" data-address-state>
    </label>

    <div class="field field-full coordinate-picker">
        <div class="coordinate-picker__header">
            <div>
                <span>Localizacao no mapa</span>
                <small>Opcional. Clique no mapa para salvar a coordenada sem enviar o endereco a um geocodificador.</small>
            </div>
            <button class="btn btn-secondary btn-small" type="button" data-use-current-location>
                <i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i> Minha localizacao
            </button>
        </div>
        <div class="coordinate-map" data-coordinate-picker data-default-lat="-14.2350" data-default-lng="-51.9253" data-default-zoom="4"></div>
        <div class="coordinate-fields">
            <label class="field">
                <span>Latitude</span>
                <input name="latitude" inputmode="decimal" value="<?= e((string)($form['latitude'] ?? '')) ?>" data-latitude readonly>
            </label>
            <label class="field">
                <span>Longitude</span>
                <input name="longitude" inputmode="decimal" value="<?= e((string)($form['longitude'] ?? '')) ?>" data-longitude readonly>
            </label>
            <button class="btn btn-ghost btn-small" type="button" data-clear-coordinates>
                <i class="fa-solid fa-xmark" aria-hidden="true"></i> Limpar ponto
            </button>
        </div>
    </div>

    <label class="field field-full">
        <span>Observacoes assistenciais</span>
        <textarea name="observacoes" placeholder="Informacoes importantes para o acompanhamento"><?= e($form['observacoes']) ?></textarea>
    </label>

    <label class="field checkbox-field field-full">
        <input type="hidden" name="ativo" value="0">
        <input type="checkbox" name="ativo" value="1" <?= $form['ativo'] ? 'checked' : '' ?>>
        <span>Paciente ativo</span>
    </label>

    <div class="form-actions field-full">
        <button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Salvar paciente</button>
        <a class="btn btn-secondary" href="pacientes.php">Cancelar</a>
    </div>
</form>
