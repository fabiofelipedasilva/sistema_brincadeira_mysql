# Sistema de Controle de Tempo (`sistema_brincadeira_mysql`)

para acessar e ver o projeto clique aqui: [brincplay.netlify.app](https://brincplay.netlify.app)

Sistema web desenvolvido em **PHP** e **MySQL** com **alerta sonoro** para gerenciar sessões de tempo e permanência em espaços de recreação ou atividades cronometradas (utilizando o banco de dados `shopping_brincadeira`).

## Funcionalidades

- **Gerenciamento de sessões:** Criação, acompanhamento e encerramento automático das sessões quando a duração configurada é atingida, com registros no banco MySQL (`sessoes`).
- **Alerta sonoro:** Notificação por áudio ao término do tempo configurado para facilitar o controle operacional da equipe.
- **Interface web local:** Acesso direto via navegador em ambiente local com estilização em **CSS**.
- **Configuração centralizada:** Conexão com o banco de dados gerenciada por arquivo de configuração (`config.php`).

## Tecnologias Utilizadas

- **Back-end:** PHP
- **Banco de Dados:** MySQL
- **Front-end:** HTML5 e CSS3
- **Ambiente Local:** XAMPP / Laragon / phpMyAdmin

## Estrutura do Repositório

```text
sistema_brincadeira_mysql/
├── assets/        # Recursos estáticos (estilos, áudios/alertas e mídias)
├── banco.sql      # Script SQL para criação do banco e da tabela de sessões
├── config.php     # Configurações de conexão com o banco de dados MySQL
├── index.php      # Interface principal e fluxo de controle das sessões
└── README.md      # Documentação do projeto
