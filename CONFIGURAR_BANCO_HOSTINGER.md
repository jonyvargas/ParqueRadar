# 🗄️ Como Configurar o Banco de Dados no Hostinger

## 📋 Passo a Passo

### 1. Criar o Banco de Dados no Hostinger

1. Acesse o **Painel de Controle (hPanel)** da Hostinger
2. Vá em **Bancos de Dados MySQL** ou **MySQL Databases**
3. Clique em **Criar novo banco de dados**
4. Preencha:
   - **Nome do banco:** `parqueradar` (ou outro nome de sua escolha)
   - **Usuário:** Crie um usuário ou use um existente
   - **Senha:** Defina uma senha forte
5. Anote as informações:
   - Nome do banco
   - Usuário
   - Senha
   - Host (geralmente `localhost` ou algo como `mysql.hostinger.com`)

---

### 2. Configurar Variáveis de Ambiente no Hostinger

No painel de **Deploy** ou **Configurações** do seu projeto no Hostinger:

#### Opção A: Variáveis de Ambiente no Deploy (Recomendado)

Se o Hostinger permitir configurar variáveis de ambiente no deploy:

1. Vá em **Variáveis de Ambiente** ou **Environment Variables**
2. Adicione as seguintes variáveis:

| Nome | Valor | Descrição |
|------|-------|-----------|
| `DB_CONNECTION` | `mysql` | Tipo de banco (mysql, pgsql, etc) |
| `DB_HOST` | `localhost` | Host do banco (ou o fornecido pela Hostinger) |
| `DB_PORT` | `3306` | Porta do MySQL (geralmente 3306) |
| `DB_DATABASE` | `seu_banco` | Nome do banco criado |
| `DB_USERNAME` | `seu_usuario` | Usuário do banco |
| `DB_PASSWORD` | `sua_senha` | Senha do banco |

#### Opção B: Arquivo .env no Servidor

Se você tiver acesso SSH ou ao gerenciador de arquivos:

1. Acesse a pasta da API (provavelmente `api/` ou `public_html/api/`)
2. Crie ou edite o arquivo `.env`
3. Adicione as configurações:

```env
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=seu_banco
DB_USERNAME=seu_usuario
DB_PASSWORD=sua_senha
```

---

### 3. Configurações Completas do .env

Além do banco de dados, configure também:

```env
APP_NAME=ParqueRadar
APP_ENV=production
APP_KEY=base64:SUA_APP_KEY_AQUI
APP_DEBUG=false
APP_URL=https://parqueradar.com.br

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=seu_banco
DB_USERNAME=seu_usuario
DB_PASSWORD=sua_senha

SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=database
```

**⚠️ IMPORTANTE:**
- `APP_KEY`: Gere uma nova chave com `php artisan key:generate` ou use a existente
- `APP_DEBUG`: Deixe como `false` em produção
- `APP_URL`: Use a URL completa do seu site (com https://)

---

### 4. Executar Migrações

Após configurar o banco, você precisa executar as migrações:

#### Via SSH (se disponível):
```bash
cd api
php artisan migrate
```

#### Via Painel Hostinger:
- Alguns planos permitem executar comandos via interface
- Ou use um script de deploy que execute as migrações automaticamente

---

### 5. Verificar Conexão

Para testar se a conexão está funcionando:

1. Acesse o painel do Hostinger
2. Vá em **MySQL Databases**
3. Use o **phpMyAdmin** para verificar se as tabelas foram criadas
4. Ou teste via código Laravel

---

## 🔍 Informações do Banco de Dados no Hostinger

### Onde encontrar as informações:

1. **Painel hPanel** → **Bancos de Dados MySQL**
2. Você verá uma lista com:
   - Nome do banco
   - Usuário
   - Host (geralmente `localhost` ou um host específico)
   - Porta (geralmente `3306`)

### Exemplo de configuração típica:

```
DB_HOST=localhost          (ou mysql.hostinger.com)
DB_PORT=3306
DB_DATABASE=u123456789_parqueradar
DB_USERNAME=u123456789_admin
DB_PASSWORD=senha_segura_aqui
```

*Nota: A Hostinger geralmente usa prefixos como `u123456789_` nos nomes de banco e usuário.*

---

## 🆘 Troubleshooting

### Erro: "Access denied for user"
- Verifique se o usuário e senha estão corretos
- Verifique se o usuário tem permissões no banco de dados
- No painel MySQL, certifique-se de que o usuário está associado ao banco

### Erro: "Unknown database"
- Verifique se o nome do banco está correto
- Certifique-se de que o banco foi criado no painel

### Erro: "Connection refused"
- Verifique se o `DB_HOST` está correto
- Alguns planos da Hostinger usam `localhost`, outros usam um host específico
- Verifique a porta (geralmente `3306` para MySQL)

### Erro: "SQLSTATE[HY000] [2002]"
- Geralmente indica problema de conexão
- Verifique se o host está correto
- Alguns servidores podem bloquear conexões externas

---

## 📝 Checklist

- [ ] Banco de dados criado no painel Hostinger
- [ ] Usuário criado e associado ao banco
- [ ] Variáveis de ambiente configuradas (ou arquivo .env criado)
- [ ] `DB_CONNECTION=mysql` configurado
- [ ] `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` configurados
- [ ] `APP_KEY` gerado
- [ ] `APP_DEBUG=false` em produção
- [ ] `APP_URL` configurado com a URL correta
- [ ] Migrações executadas (`php artisan migrate`)
- [ ] Conexão testada e funcionando

---

## 🔐 Segurança

**NUNCA** commite o arquivo `.env` no Git!

O arquivo `.env` já está no `.gitignore`, mas sempre verifique:
- ✅ `.env` está no `.gitignore`
- ✅ Use variáveis de ambiente no Hostinger quando possível
- ✅ Use senhas fortes para o banco de dados
- ✅ Não compartilhe credenciais do banco

---

**Última atualização:** Janeiro 2026
