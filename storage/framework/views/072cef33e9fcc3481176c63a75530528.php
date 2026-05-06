<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title>PlugSend WhatsApp - Configurações</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #0f0f17;
            color: #e0e0e0;
            line-height: 1.6;
        }

        .container {
            max-width: 740px;
            margin: 0 auto;
            padding: 32px 20px;
        }

        /* Header */
        .header {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 32px;
        }
        .header-icon {
            width: 48px; height: 48px;
            background: #25d366;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 24px;
        }
        .header h1 {
            font-size: 22px; font-weight: 600; color: #fff;
        }
        .header p {
            font-size: 13px; color: #888; margin-top: 2px;
        }

        /* Cards */
        .card {
            background: #1a1a2e;
            border: 1px solid #2a2a3e;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 20px;
        }
        .card-title {
            font-size: 16px; font-weight: 600; color: #fff;
            margin-bottom: 16px;
            display: flex; align-items: center; gap: 8px;
        }
        .card-title .badge {
            font-size: 11px; background: #25d366; color: #fff;
            padding: 2px 8px; border-radius: 10px; font-weight: 500;
        }

        /* Form */
        label {
            display: block;
            font-size: 13px; font-weight: 500; color: #aaa;
            margin-bottom: 6px;
        }
        input[type="text"],
        input[type="password"],
        textarea,
        select {
            width: 100%;
            padding: 10px 14px;
            background: #12121e;
            border: 1px solid #333;
            border-radius: 8px;
            color: #e0e0e0;
            font-size: 14px;
            font-family: inherit;
            transition: border-color 0.2s;
        }
        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: #25d366;
        }
        textarea { resize: vertical; min-height: 100px; }

        .field { margin-bottom: 18px; }
        .field-hint {
            font-size: 12px; color: #666; margin-top: 4px;
        }
        .field-row {
            display: flex; gap: 12px; align-items: flex-end;
        }
        .field-row .field { flex: 1; }

        /* Toggle */
        .toggle-row {
            display: flex; align-items: center; justify-content: space-between;
            padding: 12px 0;
        }
        .toggle-label { font-size: 14px; color: #e0e0e0; }
        .toggle-label small { display: block; font-size: 12px; color: #666; margin-top: 2px; }

        .toggle {
            position: relative; width: 48px; height: 26px;
            cursor: pointer;
        }
        .toggle input { display: none; }
        .toggle .slider {
            position: absolute; inset: 0;
            background: #333; border-radius: 26px;
            transition: background 0.2s;
        }
        .toggle .slider::before {
            content: ''; position: absolute;
            width: 20px; height: 20px; left: 3px; top: 3px;
            background: #fff; border-radius: 50%;
            transition: transform 0.2s;
        }
        .toggle input:checked + .slider {
            background: #25d366;
        }
        .toggle input:checked + .slider::before {
            transform: translateX(22px);
        }

        /* Buttons */
        .btn {
            padding: 10px 20px;
            border: none; border-radius: 8px;
            font-size: 14px; font-weight: 500;
            cursor: pointer; transition: all 0.2s;
            display: inline-flex; align-items: center; gap: 6px;
        }
        .btn-primary {
            background: #25d366; color: #fff;
        }
        .btn-primary:hover { background: #20bd5a; }
        .btn-secondary {
            background: #2a2a3e; color: #e0e0e0; border: 1px solid #3a3a4e;
        }
        .btn-secondary:hover { background: #333350; }
        .btn-sm { padding: 7px 14px; font-size: 13px; }
        .btn:disabled { opacity: 0.5; cursor: not-allowed; }

        .actions {
            display: flex; gap: 10px; justify-content: flex-end;
            margin-top: 8px;
        }

        /* Radio group for DDI */
        .radio-group {
            display: flex; flex-direction: column; gap: 8px;
        }
        .radio-option {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 14px;
            background: #12121e; border: 1px solid #333;
            border-radius: 8px; cursor: pointer;
            transition: border-color 0.2s;
        }
        .radio-option:has(input:checked) {
            border-color: #25d366; background: #151528;
        }
        .radio-option input[type="radio"] {
            accent-color: #25d366; width: 16px; height: 16px;
        }
        .radio-option .option-text {
            font-size: 14px; color: #e0e0e0;
        }
        .radio-option .option-hint {
            font-size: 12px; color: #666;
        }

        /* Variables tag list */
        .var-list {
            display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px;
        }
        .var-tag {
            background: #12121e; border: 1px solid #333;
            padding: 3px 10px; border-radius: 6px;
            font-size: 12px; color: #25d366; font-family: monospace;
            cursor: pointer; transition: all 0.15s;
        }
        .var-tag:hover {
            background: #25d366; color: #fff; border-color: #25d366;
        }

        /* Toast */
        .toast {
            position: fixed; bottom: 24px; right: 24px;
            padding: 12px 20px; border-radius: 10px;
            font-size: 14px; font-weight: 500;
            transform: translateY(100px); opacity: 0;
            transition: all 0.3s ease;
            z-index: 9999;
        }
        .toast.show { transform: translateY(0); opacity: 1; }
        .toast.success { background: #25d366; color: #fff; }
        .toast.error { background: #e74c3c; color: #fff; }
        .toast.info { background: #3498db; color: #fff; }

        /* Test area */
        .test-area {
            border-top: 1px solid #2a2a3e;
            margin-top: 18px; padding-top: 18px;
        }
        .test-result {
            margin-top: 12px; padding: 12px;
            background: #12121e; border-radius: 8px;
            font-size: 13px; font-family: monospace;
            white-space: pre-wrap; display: none;
            border: 1px solid #333;
        }

        /* Spinner */
        .spinner {
            width: 16px; height: 16px;
            border: 2px solid rgba(255,255,255,0.3);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin 0.6s linear infinite;
            display: none;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        .custom-ddi-field {
            margin-top: 8px;
            display: none;
        }
        .custom-ddi-field.show {
            display: block;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="header-icon">💬</div>
            <div>
                <h1>PlugSend WhatsApp</h1>
                <p>Envio automático de WhatsApp via PlugSend API</p>
            </div>
        </div>

        <!-- Ativar/Desativar -->
        <div class="card">
            <div class="toggle-row">
                <div class="toggle-label">
                    Ativar envio automático
                    <small>Quando ativo, envia mensagem no WhatsApp após venda aprovada</small>
                </div>
                <label class="toggle">
                    <input type="checkbox" id="enabled" <?php echo e(!empty($settings['enabled']) ? 'checked' : ''); ?>>
                    <span class="slider"></span>
                </label>
            </div>
        </div>

        <!-- Token API -->
        <div class="card">
            <div class="card-title">🔑 Credenciais da API</div>

            <div class="field">
                <label for="token">Token PlugSend (UAZAPI)</label>
                <div class="field-row">
                    <div class="field" style="margin-bottom:0">
                        <input type="password" id="token" value="<?php echo e($settings['token'] ?? ''); ?>"
                               placeholder="Cole seu token da API PlugSend aqui">
                    </div>
                    <button class="btn btn-secondary btn-sm" onclick="toggleTokenVisibility()" title="Mostrar/ocultar">
                        👁️
                    </button>
                </div>
                <p class="field-hint">Encontre seu token no painel do PlugSend → Configurações → API.</p>
            </div>

            <div class="actions">
                <button class="btn btn-secondary btn-sm" onclick="testConnection()" id="btnTestConn">
                    <span class="spinner" id="spinTestConn"></span>
                    Testar Conexão
                </button>
            </div>
        </div>

        <!-- Formato do Número -->
        <div class="card">
            <div class="card-title">📱 Formato do Número</div>

            <div class="field">
                <label>Como tratar o DDI do telefone?</label>
                <div class="radio-group">
                    <label class="radio-option">
                        <input type="radio" name="ddi_mode" value="auto_55"
                            <?php echo e(($settings['ddi_mode'] ?? 'auto_55') === 'auto_55' ? 'checked' : ''); ?>>
                        <div>
                            <div class="option-text">🇧🇷 Adicionar DDI 55 automaticamente</div>
                            <div class="option-hint">Se o número não começa com 55, adiciona. Ex: 11999999999 → 5511999999999</div>
                        </div>
                    </label>
                    <label class="radio-option">
                        <input type="radio" name="ddi_mode" value="raw"
                            <?php echo e(($settings['ddi_mode'] ?? '') === 'raw' ? 'checked' : ''); ?>>
                        <div>
                            <div class="option-text">📋 Usar número como está no checkout</div>
                            <div class="option-hint">Apenas remove caracteres especiais. Ideal se o checkout já salva com DDI.</div>
                        </div>
                    </label>
                    <label class="radio-option">
                        <input type="radio" name="ddi_mode" value="custom"
                            <?php echo e(($settings['ddi_mode'] ?? '') === 'custom' ? 'checked' : ''); ?>>
                        <div>
                            <div class="option-text">🌍 DDI customizado</div>
                            <div class="option-hint">Especifique um DDI diferente para adicionar.</div>
                        </div>
                    </label>
                </div>
            </div>

            <div class="field custom-ddi-field <?php echo e(($settings['ddi_mode'] ?? '') === 'custom' ? 'show' : ''); ?>" id="customDdiField">
                <label for="ddi_custom">DDI personalizado</label>
                <input type="text" id="ddi_custom" value="<?php echo e($settings['ddi_custom'] ?? '55'); ?>"
                       placeholder="Ex: 55, 351, 1" style="max-width: 120px;">
            </div>
        </div>

        <!-- Modelo de Mensagem -->
        <div class="card">
            <div class="card-title">✉️ Modelo da Mensagem</div>

            <div class="field">
                <label for="message_template">Template da mensagem</label>
                <textarea id="message_template" rows="6"><?php echo e($settings['message_template'] ?? ''); ?></textarea>
                <p class="field-hint">Use as variáveis abaixo. Clique para inserir:</p>
                <div class="var-list">
                    <span class="var-tag" onclick="insertVar('{nome}')">{nome}</span>
                    <span class="var-tag" onclick="insertVar('{email}')">{email}</span>
                    <span class="var-tag" onclick="insertVar('{phone}')">{phone}</span>
                    <span class="var-tag" onclick="insertVar('{pedido}')">{pedido}</span>
                    <span class="var-tag" onclick="insertVar('{valor}')">{valor}</span>
                    <span class="var-tag" onclick="insertVar('{produto}')">{produto}</span>
                    <span class="var-tag" onclick="insertVar('{status}')">{status}</span>
                </div>
            </div>

            <div class="field">
                <label for="trigger_status">Disparar apenas para status (opcional)</label>
                <input type="text" id="trigger_status" value="<?php echo e($settings['trigger_status'] ?? ''); ?>"
                       placeholder="Ex: paid,approved (vazio = qualquer status)">
                <p class="field-hint">Separar por vírgula. Deixe vazio para disparar em qualquer evento de venda.</p>
            </div>

            <div class="toggle-row">
                <div class="toggle-label">
                    Preview de links
                    <small>Mostrar preview quando a mensagem contiver links</small>
                </div>
                <label class="toggle">
                    <input type="checkbox" id="link_preview" <?php echo e(!empty($settings['link_preview']) ? 'checked' : ''); ?>>
                    <span class="slider"></span>
                </label>
            </div>
        </div>

        <!-- Envio de Teste -->
        <div class="card">
            <div class="card-title">🧪 Enviar Teste</div>
            <p style="font-size:13px;color:#888;margin-bottom:14px;">
                Envia uma mensagem de teste com dados fictícios para validar a integração.
            </p>

            <div class="field">
                <label for="test_phone">Número para teste</label>
                <div class="field-row">
                    <div class="field" style="margin-bottom:0">
                        <input type="text" id="test_phone" placeholder="5511999999999">
                    </div>
                    <button class="btn btn-primary btn-sm" onclick="sendTest()" id="btnSendTest">
                        <span class="spinner" id="spinSendTest"></span>
                        Enviar Teste
                    </button>
                </div>
            </div>

            <div class="test-result" id="testResult"></div>
        </div>

        <!-- Salvar -->
        <div class="actions" style="margin-top: 24px;">
            <button class="btn btn-primary" onclick="saveSettings()" id="btnSave">
                <span class="spinner" id="spinSave"></span>
                💾 Salvar Configurações
            </button>
        </div>
    </div>

    <!-- Toast -->
    <div class="toast" id="toast"></div>

    <script>
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const basePath = '/plugsend-whatsapp';

        // ── Toast ───────────────────────────────────────────────────
        function showToast(message, type = 'success') {
            const t = document.getElementById('toast');
            t.textContent = message;
            t.className = 'toast ' + type + ' show';
            setTimeout(() => t.classList.remove('show'), 3500);
        }

        // ── Collect form data ───────────────────────────────────────
        function collectSettings() {
            return {
                enabled:          document.getElementById('enabled').checked ? 1 : 0,
                token:            document.getElementById('token').value,
                ddi_mode:         document.querySelector('input[name="ddi_mode"]:checked')?.value || 'auto_55',
                ddi_custom:       document.getElementById('ddi_custom').value,
                message_template: document.getElementById('message_template').value,
                trigger_status:   document.getElementById('trigger_status').value,
                link_preview:     document.getElementById('link_preview').checked ? 1 : 0,
            };
        }

        // ── API helper ──────────────────────────────────────────────
        async function apiCall(endpoint, data = {}) {
            const res = await fetch(basePath + endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                },
                body: JSON.stringify(data),
            });
            return res.json();
        }

        // ── Save ────────────────────────────────────────────────────
        async function saveSettings() {
            const btn = document.getElementById('btnSave');
            const spin = document.getElementById('spinSave');
            btn.disabled = true; spin.style.display = 'inline-block';

            try {
                const result = await apiCall('/settings', collectSettings());
                showToast(result.message || 'Salvo!', result.success ? 'success' : 'error');
            } catch (e) {
                showToast('Erro ao salvar: ' + e.message, 'error');
            } finally {
                btn.disabled = false; spin.style.display = 'none';
            }
        }

        // ── Test Connection ─────────────────────────────────────────
        async function testConnection() {
            const btn = document.getElementById('btnTestConn');
            const spin = document.getElementById('spinTestConn');
            btn.disabled = true; spin.style.display = 'inline-block';

            try {
                const result = await apiCall('/test-connection', {
                    token: document.getElementById('token').value,
                });
                showToast(result.message, result.success ? 'success' : 'error');
            } catch (e) {
                showToast('Erro: ' + e.message, 'error');
            } finally {
                btn.disabled = false; spin.style.display = 'none';
            }
        }

        // ── Send Test ───────────────────────────────────────────────
        async function sendTest() {
            const btn = document.getElementById('btnSendTest');
            const spin = document.getElementById('spinSendTest');
            const resultEl = document.getElementById('testResult');
            btn.disabled = true; spin.style.display = 'inline-block';

            try {
                // Salvar antes de testar para usar template atualizado
                await apiCall('/settings', collectSettings());

                const result = await apiCall('/send-test', {
                    phone: document.getElementById('test_phone').value,
                    token: document.getElementById('token').value,
                });

                resultEl.style.display = 'block';
                resultEl.textContent = JSON.stringify(result, null, 2);
                showToast(result.message, result.success ? 'success' : 'error');
            } catch (e) {
                showToast('Erro: ' + e.message, 'error');
            } finally {
                btn.disabled = false; spin.style.display = 'none';
            }
        }

        // ── Toggle token visibility ─────────────────────────────────
        function toggleTokenVisibility() {
            const input = document.getElementById('token');
            input.type = input.type === 'password' ? 'text' : 'password';
        }

        // ── Insert variable into template ───────────────────────────
        function insertVar(varName) {
            const ta = document.getElementById('message_template');
            const start = ta.selectionStart;
            const end = ta.selectionEnd;
            const text = ta.value;
            ta.value = text.substring(0, start) + varName + text.substring(end);
            ta.focus();
            ta.selectionStart = ta.selectionEnd = start + varName.length;
        }

        // ── Show/hide custom DDI field ──────────────────────────────
        document.querySelectorAll('input[name="ddi_mode"]').forEach(radio => {
            radio.addEventListener('change', () => {
                const field = document.getElementById('customDdiField');
                field.classList.toggle('show', radio.value === 'custom' && radio.checked);
            });
        });
    </script>
</body>
</html>
<?php /**PATH /home/u429267632/domains/procheckout.com.br/public_html/app/storage/app/plugins-installed/plugsend-whatsapp/src/../views/settings.blade.php ENDPATH**/ ?>