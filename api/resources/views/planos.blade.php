<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Planos - Parque Radar</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .plans-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .plan-card {
            background: white;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: transform 0.2s;
        }
        .plan-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        .plan-card.destaque {
            border: 2px solid #1976d2;
        }
        .plan-title {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 10px;
        }
        .plan-price {
            font-size: 36px;
            font-weight: bold;
            color: #1976d2;
            margin: 20px 0;
        }
        .plan-description {
            color: #666;
            margin-bottom: 20px;
            min-height: 60px;
        }
        .btn-assinar {
            width: 100%;
            padding: 12px;
            background: #1976d2;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            cursor: pointer;
            text-decoration: none;
            display: block;
            text-align: center;
        }
        .btn-assinar:hover {
            background: #1565c0;
        }
        .loading {
            display: none;
            text-align: center;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <h1>Planos Disponíveis</h1>
    <div id="plans-container" class="plans-container">
        <div class="loading">Carregando planos...</div>
    </div>

    <script>
        fetch('/api/planos')
            .then(res => res.json())
            .then(data => {
                const container = document.getElementById('plans-container');
                container.innerHTML = '';
                
                if (data.success && data.data) {
                    data.data.forEach(plan => {
                        const card = document.createElement('div');
                        card.className = 'plan-card' + (plan.destaque ? ' destaque' : '');
                        card.innerHTML = `
                            <div class="plan-title">${plan.titulo_exibicao}</div>
                            <div class="plan-price">${plan.moeda} ${(plan.preco_centavos / 100).toFixed(2)}</div>
                            <div class="plan-description">${plan.descricao || ''}</div>
                            <button class="btn-assinar" onclick="assinarPlano('${plan.id}')">ASSINE AGORA</button>
                        `;
                        container.appendChild(card);
                    });
                }
            })
            .catch(err => {
                document.getElementById('plans-container').innerHTML = '<p>Erro ao carregar planos</p>';
                console.error(err);
            });

        async function assinarPlano(planId) {
            try {
                const response = await fetch('/api/checkout/mercadopago', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    credentials: 'include',
                    body: JSON.stringify({ plan_id: planId })
                });

                const data = await response.json();

                if (data.success && data.init_point) {
                    window.location.href = data.init_point;
                } else if (data.success && data.sandbox_init_point) {
                    window.location.href = data.sandbox_init_point;
                } else {
                    alert('Erro ao criar checkout: ' + (data.message || 'Erro desconhecido'));
                }
            } catch (err) {
                alert('Erro ao processar solicitação');
                console.error(err);
            }
        }
    </script>
</body>
</html>
