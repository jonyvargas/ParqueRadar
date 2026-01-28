<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Minha Assinatura - Parque Radar</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .status {
            padding: 10px 20px;
            border-radius: 4px;
            display: inline-block;
            margin-bottom: 20px;
        }
        .status.ativa {
            background: #4caf50;
            color: white;
        }
        .status.expirada {
            background: #f44336;
            color: white;
        }
        .status.cancelada {
            background: #999;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Minha Assinatura</h1>
        <div id="subscription-content">
            <p>Carregando...</p>
        </div>
    </div>

    <script>
        fetch('/api/user')
            .then(res => res.json())
            .then(data => {
                // Buscar subscription do usuário
                return fetch('/api/minha-assinatura');
            })
            .then(res => res.json())
            .then(data => {
                const content = document.getElementById('subscription-content');
                if (data.success && data.data) {
                    const sub = data.data;
                    content.innerHTML = `
                        <div class="status ${sub.status.toLowerCase()}">${sub.status}</div>
                        <h2>${sub.plan.titulo_exibicao}</h2>
                        <p><strong>Iniciada em:</strong> ${new Date(sub.started_at).toLocaleString('pt-BR')}</p>
                        ${sub.ends_at ? `<p><strong>Válida até:</strong> ${new Date(sub.ends_at).toLocaleString('pt-BR')}</p>` : '<p><strong>Tipo:</strong> Vitalício</p>'}
                    `;
                } else {
                    content.innerHTML = '<p>Você não possui assinatura ativa. <a href="/planos">Assinar agora</a></p>';
                }
            })
            .catch(err => {
                document.getElementById('subscription-content').innerHTML = '<p>Erro ao carregar assinatura</p>';
                console.error(err);
            });
    </script>
</body>
</html>
