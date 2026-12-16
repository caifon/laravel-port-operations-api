# Port Operations API

API REST em Laravel para controle de movimentações portuárias: clientes, contêineres, armazéns/terminais e movimentações (entrada, saída e transferência), com relatórios agregados em SQL e suíte de testes em PHPUnit.

Projeto de estudo e portfólio. Todos os nomes de clientes e terminais nos dados de exemplo são fictícios.

## Stack

- PHP 8.3+ e Laravel 13
- SQLite em desenvolvimento e nos testes (migrations e queries portáveis para MySQL/PostgreSQL, ver abaixo)
- PHPUnit 12 (testes de feature via HTTP e teste da camada de serviço)
- Eloquent ORM para o CRUD, query builder para os relatórios agregados

## Como rodar

Pré-requisitos: PHP 8.3+ com as extensões `mbstring`, `xml`, `curl`, `zip`, `sqlite3`/`pdo_sqlite` e `bcmath`, mais o Composer.

### Windows (PowerShell)

```powershell
git clone <url-do-repositorio>
cd laravel-port-operations-api
composer install
Copy-Item .env.example .env
php artisan key:generate
# cria o arquivo do banco SQLite, se ainda não existir
New-Item -ItemType File database/database.sqlite -Force
php artisan migrate --seed
php artisan serve
```

A API sobe em `http://127.0.0.1:8000/api`.

### Linux/macOS

```bash
git clone <url-do-repositorio>
cd laravel-port-operations-api
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

O seeder cria 6 clientes fictícios, 4 terminais, cerca de 40 contêineres e o histórico de movimentações, parte delas abertas.

### Rodar os testes

```bash
php artisan test
```

A suíte usa SQLite em memória (`DB_DATABASE=:memory:` no `phpunit.xml`) e `RefreshDatabase`, então não toca no banco de desenvolvimento. São 25 testes, 112 assertions, cobrindo CRUD, validação, a regra de negócio, rollback de transação e os três relatórios.

## Endpoints

| Método | Rota | Descrição |
| --- | --- | --- |
| GET | `/api/containers` | Lista paginada. Filtros: `status`, `client_id`, `warehouse_id`, `search` (trecho do código), `per_page` (máx. 100) |
| POST | `/api/containers` | Cria contêiner. Código no formato ISO 6346 (4 letras + 7 dígitos), único |
| GET | `/api/containers/{id}` | Detalhe, com cliente, armazém e movimentação aberta |
| PUT/PATCH | `/api/containers/{id}` | Atualiza (a unicidade do código ignora o próprio registro) |
| DELETE | `/api/containers/{id}` | Exclui, se não houver histórico de movimentações (senão, 422) |
| GET | `/api/movements` | Lista paginada. Filtros: `status`, `type`, `container_id`, `warehouse_id`, `from`, `to` |
| POST | `/api/movements` | Registra movimentação (dentro de transação) |
| PATCH | `/api/movements/{id}/close` | Fecha a movimentação e libera o contêiner |
| GET | `/api/reports/movements-by-client` | Agregado por cliente. Parâmetros: `min_movements`, `from`, `to` |
| GET | `/api/reports/movements-by-warehouse` | Resumo por armazém/terminal, incluindo os sem movimentação |
| GET | `/api/reports/idle-containers` | Contêineres sem movimentação há N dias (`days`, padrão 30) |

### Exemplos

Criar contêiner:

```bash
curl -X POST http://127.0.0.1:8000/api/containers \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"client_id": 1, "warehouse_id": 1, "code": "MSCU1234567", "type": "40hc", "gross_weight_kg": 24500.50}'
```

Registrar movimentação:

```bash
curl -X POST http://127.0.0.1:8000/api/movements \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"container_id": 1, "warehouse_id": 2, "origin_warehouse_id": 1, "type": "transferencia"}'
```

Resposta de um relatório (`GET /api/reports/movements-by-client?min_movements=10`):

```json
{
  "data": [
    {
      "client_id": 4,
      "client_name": "Distribuidora Serra Azul Ltda",
      "total_containers": 8,
      "total_movements": 25,
      "open_movements": 4,
      "entries": 6,
      "exits": 10,
      "transfers": 9
    }
  ]
}
```

## Regra de negócio central

Um contêiner não pode ter duas movimentações abertas ao mesmo tempo. A regra vive em `app/Services/MovementService.php`, não no controller:

1. `DB::transaction` envolve a operação inteira: atualizar o contêiner e inserir a movimentação acontecem juntos ou não acontecem.
2. `lockForUpdate()` trava a linha do contêiner até o fim da transação, então duas requisições simultâneas não furam a regra.
3. Se já existe movimentação aberta, a API responde **422** com a mensagem no campo `container_id`, no mesmo formato dos erros de validação do Laravel.

Há um teste específico de rollback: forçando uma violação de foreign key no insert da movimentação, o update anterior do contêiner é desfeito pela transação (`tests/Feature/MovementServiceTest.php`).

## Modelagem e decisões

```
clients 1───N containers N───1 warehouses
                  │
                  1
                  │
                  N
              movements N───1 warehouses (destino)
                        N───1 warehouses (origem, opcional)
```

- `containers.code` é `unique` no banco, não só na validação: validação protege a experiência, constraint protege o dado.
- Foreign keys com `restrictOnDelete` onde apagar o pai destruiria histórico (cliente com contêineres, contêiner com movimentações) e `nullOnDelete` onde o vínculo é só localização atual.
- Índices nas colunas de busca frequente: `movements(container_id, status)` sustenta a consulta da regra de negócio, `movements(status, started_at)` e `movements(warehouse_id, started_at)` sustentam listagens e relatórios, `containers(client_id, status)` e `containers(warehouse_id, status)` sustentam os filtros do CRUD.
- Status e tipo são enums PHP (`app/Enums`) com cast no model: o banco guarda string legível (`aberta`, `transferencia`), o código trabalha com tipo.
- Controllers finos: validação em FormRequests, regra em Services, saída em API Resources. Listagens usam eager loading (`with([...])`) para não cair em N+1.

## As queries dos relatórios

Os relatórios usam query builder com SQL padrão, sem função específica de um banco. É isso que torna o projeto portável de SQLite para MySQL/PostgreSQL sem reescrever query: basta trocar `DB_CONNECTION` e as credenciais no `.env`.

### Movimentações por cliente (JOIN + GROUP BY + HAVING)

```sql
SELECT clients.id AS client_id,
       clients.name AS client_name,
       COUNT(DISTINCT containers.id) AS total_containers,
       COUNT(movements.id) AS total_movements,
       SUM(CASE WHEN movements.status = 'aberta' THEN 1 ELSE 0 END) AS open_movements,
       SUM(CASE WHEN movements.type = 'entrada' THEN 1 ELSE 0 END) AS entries,
       SUM(CASE WHEN movements.type = 'saida' THEN 1 ELSE 0 END) AS exits,
       SUM(CASE WHEN movements.type = 'transferencia' THEN 1 ELSE 0 END) AS transfers
FROM clients
JOIN containers ON containers.client_id = clients.id
JOIN movements  ON movements.container_id = containers.id
-- WHERE movements.started_at BETWEEN ? AND ?   (filtro de período opcional)
GROUP BY clients.id, clients.name
HAVING COUNT(movements.id) >= ?                  -- min_movements
ORDER BY total_movements DESC;
```

Pontos que valem a leitura: `COUNT(DISTINCT containers.id)` porque o JOIN com movimentações multiplicaria a contagem de contêineres; `SUM(CASE WHEN ...)` faz contagem condicional numa passada só, sem subqueries; o filtro de mínimo fica no `HAVING`, porque ele filtra depois de agregar, não linha a linha como o `WHERE`.

### Resumo por armazém (LEFT JOIN)

```sql
SELECT warehouses.id, warehouses.name, warehouses.code, warehouses.city,
       COUNT(movements.id) AS total_movements,
       SUM(CASE WHEN movements.status = 'aberta'  THEN 1 ELSE 0 END) AS open_movements,
       SUM(CASE WHEN movements.status = 'fechada' THEN 1 ELSE 0 END) AS closed_movements,
       (SELECT COUNT(*) FROM containers
         WHERE containers.warehouse_id = warehouses.id) AS containers_on_site
FROM warehouses
LEFT JOIN movements ON movements.warehouse_id = warehouses.id
GROUP BY warehouses.id, warehouses.name, warehouses.code, warehouses.city
ORDER BY total_movements DESC;
```

O `LEFT JOIN` mantém no resultado o terminal que ainda não movimentou nada, zerado, em vez de fazê-lo sumir do relatório. `COUNT(movements.id)` conta 0 nesse caso porque conta só valores não nulos, diferente de `COUNT(*)`.

### Contêineres parados (anti-join)

```sql
SELECT containers.id, containers.code, containers.type, containers.status,
       clients.name AS client_name,
       warehouses.name AS warehouse_name,
       (SELECT MAX(m2.started_at) FROM movements m2
         WHERE m2.container_id = containers.id) AS last_movement_at
FROM containers
JOIN clients ON clients.id = containers.client_id
LEFT JOIN warehouses ON warehouses.id = containers.warehouse_id
LEFT JOIN movements
       ON movements.container_id = containers.id
      AND movements.started_at >= ?        -- corte: hoje - N dias
WHERE movements.id IS NULL
ORDER BY containers.code;
```

O truque está na condição de data dentro do `ON` do `LEFT JOIN`, não no `WHERE`: o join só casa movimentações recentes, e o `IS NULL` seleciona quem não casou nenhuma, ou seja, quem está parado há pelo menos N dias, incluindo quem nunca se moveu.

## Estrutura

```
app/
  Enums/                  ContainerStatus, MovementStatus, MovementType
  Http/
    Controllers/Api/      ContainerController, MovementController, ReportController
    Requests/             validação de entrada (FormRequests)
    Resources/            formato de saída da API
  Models/                 Client, Warehouse, Container, Movement
  Services/               MovementService (regra + transação), ReportService (queries)
database/
  factories/              dados de teste e de demonstração
  migrations/             schema com FKs, unique e índices
  seeders/                DatabaseSeeder com operação fictícia
routes/api.php            rotas da API
tests/Feature/            ContainerApiTest, MovementApiTest,
                          MovementServiceTest, ReportApiTest
```

## O que os testes cobrem

- CRUD de contêineres: criação, código duplicado (422), formato ISO inválido (422), filtros e paginação, 404, update mantendo o próprio código, delete com e sem histórico.
- Movimentações: registro atualizando o contêiner, segunda movimentação aberta recusada com 422 e mensagem, fechamento liberando o contêiner, fechar duas vezes (422), validação de payload, filtros da listagem.
- Transação: rollback do update do contêiner quando o insert da movimentação viola foreign key.
- Relatórios: agregados conferidos com dados controlados via factories, `HAVING` por mínimo, filtro de período, armazém vazio aparecendo zerado via `LEFT JOIN`, anti-join dos parados incluindo contêiner que nunca se moveu.

## Próximos passos honestos

- Autenticação (Sanctum) e autorização por perfil: hoje a API é aberta, adequada para estudo local, não para produção.
- Constraint parcial no banco para a regra "uma movimentação aberta por contêiner" (índice único parcial no PostgreSQL/SQLite); hoje a garantia é transacional, com lock na linha do contêiner.
- Paginação também nos relatórios e cache dos agregados se o volume crescer.
- CI rodando `php artisan test` a cada push.
