# 🚀 Configurações de Deploy - Hostinger

## Configurações na Tela "Revisar configurações de compilação"

### ✅ Configurações a Manter

1. **Configuração predefinida:**
   - ✅ **Vite** (Quasar usa Vite como build tool)

2. **Branch:**
   - ✅ **main** (ou a branch que você deseja fazer deploy)

3. **Versão do Node:**
   - ✅ **22.x** (compatível com o projeto - package.json aceita ^22)

4. **Domínio:**
   - ✅ **parqueradar.com.br** (verificar se está correto)

---

### ⚠️ PROBLEMA: Diretório Raiz está como "api"

O Hostinger está configurado com **diretório raiz: `api`**, mas o frontend está na pasta `app`. O build estava tentando compilar o Laravel em vez do Quasar.

---

### ✅ SOLUÇÃO: Modificar package.json do diretório api

Como o Hostinger executa `npm run build` no diretório `api` (raiz configurada), modificamos o `package.json` do diretório `api` para fazer o build do app Quasar.

#### 📝 O que foi feito:

O arquivo `api/package.json` foi modificado para que o script `build`:
1. Entre no diretório `app` (subindo um nível: `../app`)
2. Instale as dependências do Quasar
3. Execute o build do Quasar

#### 1. Configurações de compilação e saída

Clique em **"Alterar"** e configure:

**Comando de build:**
- ✅ Selecione: **`npm run build`**

**Diretório de saída:**
```
app/dist/spa
```

**Como funciona:**
- O Hostinger executa `npm run build` no diretório **`api`** (raiz configurada)
- O `package.json` do `api` tem um script que sobe um nível e entra em `app` (`../app`)
- Instala as dependências e executa o build do Quasar
- Os arquivos são gerados em `app/dist/spa`
- Configure o diretório de saída como `app/dist/spa`

**⚠️ IMPORTANTE:** 
- Certifique-se de que o arquivo `api/package.json` foi commitado com a modificação
- O script usa `cd ../app` para sair do diretório `api` e entrar em `app`

#### 2. Variáveis de ambiente

Clique em **"Adicionar"** e configure:

| Nome | Valor | Descrição |
|------|-------|-----------|
| `VITE_API_URL` | `https://api.parqueradar.com.br/api` | URL completa da API Laravel |

**⚠️ IMPORTANTE:** 
- Substitua `https://api.parqueradar.com.br/api` pela URL real da sua API
- Se a API estiver no mesmo domínio, use: `https://parqueradar.com.br/api`
- Se estiver em subdomínio diferente, ajuste conforme necessário

---

## 📋 Checklist Final

Antes de finalizar o deploy, verifique:

- [ ] **Arquivo `api/package.json` modificado** com script de build do app (já modificado ✅)
- [ ] **Comando de build:** Selecione `npm run build` (o script no api cuida do resto)
- [ ] **Diretório de saída configurado:** `app/dist/spa`
- [ ] **Variável `VITE_API_URL` adicionada** com a URL correta da API
- [ ] **Domínio verificado:** `parqueradar.com.br`
- [ ] **Branch correta selecionada:** `main`
- [ ] **Diretório raiz:** Deixe como está (não precisa alterar se usar comando customizado)

---

## 🔍 Como o Frontend se Conecta à API

O frontend está configurado para usar a variável de ambiente `VITE_API_URL` (arquivo `app/src/boot/axios.js`).

**Comportamento:**
1. Se `VITE_API_URL` estiver definida → usa essa URL
2. Se não estiver definida → tenta detectar automaticamente (localhost:8000)

**Para produção, sempre defina `VITE_API_URL`!**

---

## 📝 Notas Adicionais

- O projeto usa **Quasar Framework v2** com **Vue 3**
- Build tool: **Vite**
- Modo: **SPA** (Single Page Application)
- Router mode: **history** (requer configuração de rewrite no servidor)

### Configuração de Servidor (se necessário)

Se você tiver acesso às configurações do servidor, certifique-se de que todas as rotas sejam redirecionadas para `index.html` (necessário para o Vue Router no modo history).

**Exemplo de `.htaccess` (Apache):**
```apache
<IfModule mod_rewrite.c>
  RewriteEngine On
  RewriteBase /
  RewriteRule ^index\.html$ - [L]
  RewriteCond %{REQUEST_FILENAME} !-f
  RewriteCond %{REQUEST_FILENAME} !-d
  RewriteRule . /index.html [L]
</IfModule>
```

---

## 🆘 Troubleshooting

### Problema: Diretório raiz não pode ser alterado
- ✅ **Solução:** Use comando de build customizado: `cd app && npm install && npm run build`
- Configure o diretório de saída como: `app/dist/spa`
- O Hostinger não permite alterar o diretório raiz, mas você pode trabalhar a partir de subdiretórios via comandos

### Problema: "ERROR: No output directory found after build"
- ✅ **Solução aplicada:** Modifique o `api/package.json` para fazer build do app Quasar
- O script deve ser: `"build": "cd ../app && npm install && npm run build"`
- Configure o diretório de saída como: `app/dist/spa`
- Certifique-se de que o `api/package.json` foi commitado com a alteração

### Problema: Build falha
- Verifique se o Node.js 22.x está instalado
- Verifique se o `api/package.json` tem o script correto: `"build": "cd ../app && npm install && npm run build"`
- Verifique se todas as dependências estão instaladas (`npm install`)
- Verifique os logs de build no painel do Hostinger para erros específicos

### Problema: App não carrega
- Verifique se o diretório de saída está correto (`dist/spa`)
- Verifique se o servidor está configurado para servir arquivos estáticos

### Problema: Erro de conexão com API
- Verifique se `VITE_API_URL` está configurada corretamente
- Verifique se a API está acessível e CORS está configurado
- Verifique o console do navegador para erros específicos

---

## 🗄️ Configuração do Banco de Dados

Para configurar o banco de dados MySQL no Hostinger, consulte o guia completo:

📖 **[CONFIGURAR_BANCO_HOSTINGER.md](./CONFIGURAR_BANCO_HOSTINGER.md)**

**Resumo rápido:**
1. Crie o banco de dados no painel Hostinger (MySQL Databases)
2. Configure as variáveis de ambiente:
   - `DB_CONNECTION=mysql`
   - `DB_HOST=localhost` (ou o host fornecido)
   - `DB_PORT=3306`
   - `DB_DATABASE=nome_do_banco`
   - `DB_USERNAME=usuario`
   - `DB_PASSWORD=senha`
3. Execute as migrações: `php artisan migrate`

---

**Última atualização:** Janeiro 2026
