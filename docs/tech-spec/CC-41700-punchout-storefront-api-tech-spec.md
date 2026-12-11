# PunchOut Support in Storefront API - Technical Specification

> - **Status**: Draft - Review
> - **Created**: 2026-12-10
> - **Ticket**: [CC-41700](https://spryker.atlassian.net/browse/CC-41700)
> - **PRD**: none. **Solution design**: [Punchout support in Storefront API](https://spryker.atlassian.net/wiki/spaces/CORE/pages/6524370950/Punchout+support+in+Storefront+API)
> - **Implementation**: TBD
> - **Feature docs**: `readme.md`, section "Headless integration" (planned)

## 1. Overview & Business Context

### 1.1 Problem Statement

`spryker-eco/punchout-gateway` implements the OCI and cXML PunchOut flows.
All entry points are in Yves (`SprykerEco\Yves\PunchoutGateway\Controller\CxmlController` and `OciController`).
The Yves layer does these steps:

- It logs in the buyer through the Symfony security session (`LoginModel`).
- It writes the current store and the CSP headers to the Yves session.
- It renders the "Transfer Cart" form through a Yves widget.

A headless frontend (SPA) does not use Yves.
It calls the Storefront API (API Platform).
Without Yves, none of the three PunchOut steps works: setup or login, shopping session, and cart transfer-back.

### 1.2 Business Goals

- Let shops with a headless frontend and without Yves accept PunchOut buyers from eProcurement systems.
- Keep the existing connection data and URL paths, so that procurement system admins change only the host.
- Give the headless frontend developers the API contract and the frontend responsibilities to implement PunchOut support.
- Keep the current Yves integration working, so that existing projects can update without changes.

### 1.3 Target Users

- **Buyer**: a customer who starts a PunchOut session from an eProcurement system, fills a cart in the headless shop, and transfers the cart back.
- **eProcurement system**: the machine client that sends the cXML `PunchOutSetupRequest` or the OCI login, and receives the transferred cart.
- **Frontend developer**: the developer who builds the PunchOut route and the "Transfer cart" action of the headless frontend.
- **Shop operator**: the Back Office user who manages PunchOut connections and credentials. The operator selects the channel of each connection: Yves or Storefront API.
- **Backend developer**: the developer who integrates the PunchOut Storefront API into a project (plugins, routes, configuration).

### 1.4 Functional Requirements

- [ ] FR1: An eProcurement system sends a cXML `PunchOutSetupRequest` to a Storefront API endpoint. The endpoint returns a cXML `PunchOutSetupResponse`. Its `StartPage` URL points to the frontend start URL of the connection.
- [ ] FR2: An eProcurement system sends an OCI login (POST form) to a Storefront API endpoint. The endpoint redirects the buyer's browser to the frontend start URL of the connection. The endpoint does not accept GET (see D11).
- [ ] FR3: Both protocols use one handoff. The frontend start URL contains a one-time `session` token. The SPA exchanges the token for a customer OAuth access token, the PunchOut cart UUID and the store name.
- [ ] FR4: The token exchange uses a dedicated OAuth grant type `punchout_session`. The grant follows the design of the `customer_impersonation` grant.
- [ ] FR5: The SPA works with the PunchOut cart through the existing Storefront cart API (`/carts`, `/cart-items`).
- [ ] FR6: The SPA gets the transfer-back form data (`actionUrl`, `formTarget`, `fields`) of a PunchOut cart from a Storefront API resource. The SPA renders the form and submits it to the eProcurement system.
- [ ] FR7: The cart resource shows if a cart is a PunchOut cart, and its protocol. The SPA uses this data to show the "Transfer cart" action.
- [ ] FR8: The module documentation describes the backend integration: plugin wiring, Storefront API routes and configuration.
- [ ] FR9: The module documentation describes the frontend integration: the PunchOut flow, the API contract, the store handling, the token storage and the security headers that the frontend host must set.
- [ ] FR10: Each connection has a channel: Yves or Storefront API. A connection works only through the endpoints of its channel.
- [ ] FR11: A Storefront API connection has a mandatory frontend start URL. A Yves connection does not use this URL.
- [ ] FR12: The Back Office connection list shows the channel of each connection.

### 1.5 Non-Functional Requirements

- Performance:
  - The token exchange is one OAuth request and one session lookup.
  - Cart calls have no extra cost, apart from the existing quote expander.
- Security:
  - The session token of a Storefront API connection expires on its first grant attempt, whatever the result. The token works one time and cannot be reused. (The existing Yves cXML start does not consume the token. This feature does not change it.) The session token validity limits its lifetime (`getSessionTokenValidityInSeconds()`, default 600 s).
  - The invalidation is atomic (one conditional `UPDATE`). Two concurrent exchanges of the same token cannot both succeed.
  - The grant accepts only a valid, unconsumed PunchOut session token of an active Storefront API connection. The Storefront API `/token` endpoint accepts only the `password` and `refresh_token` grants (`AuthRestApi` `OauthToken::ALLOWED_GRANT_TYPES`). But any code can call `OauthClient::processAccessTokenRequest()` with every configured grant, so the grant protects itself (defence in depth).
  - The transfer-backed resource returns data only for carts that the authenticated customer owns (`quote.customerReference` equals the customer reference of the token). Shared carts of other customers give `404`.
  - The OCI login accepts only POST. The OCI credentials (`USERNAME`, `PASSWORD`) never appear in a URL, so they do not go to the browser history, the server logs or the `Referer` header.
  - A request through the wrong channel gets the same response as a request for an unknown connection. The response does not show that the connection exists.
- Scalability: all flows are synchronous. The feature adds no queues, events or new tables.
- Compatibility:
  - The feature reuses the existing connection data (`request_url`, `sender_identity`, credentials, mappings) without changes.
  - Existing connections have the channel Yves and work as before.
  - The URL path templates stay the same (`/punchout-cxml-setup[/{connectionSlug}]`, `/punchout-gateway/oci/{connectionSlug}`). eProcurement systems change only the host.

### 1.6 Acceptance Criteria

1. A valid cXML `PunchOutSetupRequest` for a Storefront API connection to the Storefront API returns a `PunchOutSetupResponse`. Its `StartPage` is `{frontendStartUrl}?session={token}`, with the frontend start URL of the connection.
2. An invalid cXML request (bad credentials, bad XML) returns a cXML error status with HTTP `401`, the same as the Yves endpoint.
3. A valid OCI login (POST) for a Storefront API connection to the Storefront API returns `302` to `{frontendStartUrl}?session={token}`. An invalid OCI login returns an empty `401` response. A GET request to the OCI endpoint returns `405 Method Not Allowed`.
4. `POST /punchout-sessions` with a valid token returns `201` with `accessToken`, `refreshToken`, `tokenType`, `expiresIn`, `cartId`, `storeName` and `protocol`.
5. A second exchange of the same token returns `401`. An unknown or expired token also returns `401` with the same generic error. A token of a Yves connection returns `401`.
6. Two concurrent exchanges of the same token give exactly one success (D6).
7. With the issued access token, the SPA can read and change the PunchOut cart through `/carts` and `/cart-items`.
8. `GET /carts/{cartId}` returns `isPunchout` and `punchoutProtocol`.
9. `GET /punchout-cart-transfers/{cartId}` returns the cXML `PunchOutOrderMessage` or the OCI fields for a PunchOut cart of the customer. It returns `404` for a cart of another customer, and `422` for a cart that is not a PunchOut cart.
10. A request for a Yves connection to the Storefront API, or for a Storefront API connection to Yves, gets the response for an unknown connection (cXML: error status with HTTP `401`; OCI: empty `401`). The log entry says that the `isApi` flag does not match.
11. The existing Yves integration works without changes. Existing connections have the channel Yves.
12. In the Back Office connection form, a radio group selects the channel "Yves" (default) or "Storefront API".
    - For "Storefront API", the form shows the field "Frontend start URL". The field is mandatory in the browser and in the server-side form validation. The value must be an absolute `https://` URL.
    - For "Storefront API", the OCI form method is POST. The form does not offer GET.
    - For "Yves", the form hides the field "Frontend start URL".
13. The Back Office connection list has a column "Channel" with "Yves" or "Storefront API".
14. A Storefront API connection without a stored frontend start URL (for example, after a manual database change) fails the setup or login: cXML error status with HTTP `401`, OCI empty `401`. The log entry gives the reason.
15. The Back Office configuration values for logging, session token validity and session token length have an effect. The token validity and the token length apply to cXML and OCI tokens.
16. The module `readme.md` has a "Headless integration" section. The section contains the backend integration steps (FR8) and the frontend responsibilities (FR9). The section states that the OCI login accepts only POST (D11).
17. The demo shop console `punchout-gateway:demo-connection:create` also creates one cXML and one OCI connection with the channel "Storefront API". Their frontend start URL is the local `http://` URL of the demo frontend page (D18).
18. `OauthClient::processAccessTokenRequest()` with the grant `punchout_session` and a valid token returns customer tokens (FR4). The Storefront API `/token` endpoint rejects the grant `punchout_session` (D5).
19. The Yves `/punchout-cxml-start` rejects a token of a Storefront API connection and a token of an OCI session.

## 2. Technical Specification

### 2.1 Technical Context and Hints

- **Hybrid Storefront API layer.**
  - The protocol endpoints (eProcurement system → shop) are plain Symfony route controllers in the Storefront API application (`GlueStorefront`). They take XML or form input and return XML or a `302`. They call the existing `PunchoutGatewayClient`.
  - The frontend endpoints (SPA → shop) are API Platform resources (`*.resource.yml`).
  - The Zed changes are small: a channel flag and a frontend start URL for each connection, a session token for OCI, atomic token consumption, and a new OAuth grant with its three OAuth plugins (grant type configuration, user provider, scope provider).
  - The API Platform processor and provider are in `src/SprykerEco/Glue/PunchoutGateway/Api/Storefront/`. `ApiDirectoryLocator` looks up API classes under `<sourceDirectory>[/*][/src/*]/Glue/*/Api/<Type>` and resource files under `<sourceDirectory>[/*[/*]]/resources/api/<type>`. For `vendor/spryker-eco`, the module matches `punchout-gateway/src/SprykerEco/Glue/PunchoutGateway/Api/Storefront` and `punchout-gateway/resources/api/storefront`.
- **Reference patterns.**
  - Grant: `Spryker\Zed\OauthCustomerConnector\Business\League\Grant\CustomerImpersonationGrantType` and `CustomerImpersonationOauthGrantTypeConfigurationProviderPlugin`.
  - User identifier: `OauthCustomerConnectorFacadeInterface::getCustomerImpersonationOauthUser()`. The new user provider delegates to it, so that the customer and company-user identifier expanders run the same way as for other customer tokens.
  - API Platform token resource: `agent-customer-impersonation-access-tokens.resource.yml` (`AgentAuthRestApi`).
  - Resource extension from a second module: `OrderAmendmentsRestApi/resources/api/storefront/carts.resource.yml` adds to the `carts` resource of `CartsRestApi`. `OrderAmendmentRestCartAttributesMapperPlugin` fills the attribute.
- **Existing module API (verified names).**
  - Repository: `PunchoutGatewayRepository::findValidPunchoutSessionByToken()` finds a session with `valid_to` in the future and an active connection. Only the Zed layer can call it.
  - Client: `processPunchoutCxmlSetupRequest()`, `startPunchoutCxmlSession()`, `processPunchoutOciStartRequest()`.
  - Facade: `processPunchoutCxmlSetupRequest()`, `processPunchoutOciLoginRequest()`, `startPunchoutCxmlSession()`.
  - Service: `buildCxmlPunchoutOrderMessage()`, `mapOciFormData()`, `encodeCxml()`, `buildCxmlPayload()`, `buildCxmlStatus()`.
  - The OCI method name differs between the Client (`processPunchoutOciStartRequest`) and the Facade (`processPunchoutOciLoginRequest`). The spec uses the name of each layer.
- **Storefront API routing.** `config/GlueStorefront/routes/` contains only `api_platform.php` and `mcp.php`. The plain controllers need a new route file. The kernel (`MicroKernelTrait::configureRoutes()`) imports every `routes/*.php` file, so the new file needs no registration. A spike checks that plain routes do not collide with the API Platform listeners (format negotiation, error rendering, the `xml` format that `config/GlueStorefront/packages/api_platform.php` registers for `application/xml` and `text/xml`). The spike also checks the service registration (autowiring) of the vendor controllers. The only route outside API Platform today is the MCP endpoint `/mcp` (Symfony MCP bundle loader, `routes/mcp.php`). The spike uses it as the reference for a plain controller next to the API Platform listeners.
- **API Platform resource discovery.** `config/GlueStorefront/packages/spryker_api_platform.php` already reads resource files from `vendor/spryker-eco`.
- **Connection configuration storage.** `spy_punchout_connection.configuration` (JSON) holds the protocol settings and the field mapping. `PunchoutConnectionMapper` writes and reads it. The new keys `isApi` and `frontendStartUrl` go into the same JSON. No migration is necessary.
- **OCI form method check.** `PunchoutOciLoginProcessor` (`Business/Oci/Processor/PunchoutOciLoginProcessor.php:68-74`) compares the stored form method with the request method. The channel check goes next to this check.
- **Configuration key bug (verified at runtime).** Commit `eb8372d` moved the configuration YAML to feature `integrations`, tab `punchout`. The key constants in `Shared\PunchoutGatewayConfig` (`:128-132`) still use `punchout_gateway:general:…` and `punchout_gateway:cxml:…`. After `configuration:sync`, the settings map has only `integrations:punchout:…` keys. `getModuleConfig()` then returns the defaults (logging: the environment value `PunchoutGatewayConstants::ENABLE_LOGGING` or `false`; 600; 32) and ignores the stored values. `Zed\PunchoutGatewayConfig` and `Yves\PunchoutGatewayConfig` both read the logging key.
- **Decisions.**

| # | Topic | Decision |
|---|---|---|
| D1 | Code location | All code (Zed, Client, Service, Glue, OAuth plugins) is in `spryker-eco/punchout-gateway`. The demo shop only wires plugins, config, routes and demo connections, and adds two standalone demo pages (`public/Yves/`). |
| D2 | Frontend start URL | One URL for each Storefront API connection, in the connection configuration JSON (`frontendStartUrl`). Mandatory when `isApi = true`, not used when `isApi = false`. Replaces the store-level `FRONTEND_START_URLS` of the solution design. |
| D3 | OCI login failure | Same as Yves: empty `401` response (`PunchoutGatewayConfig::HTTP_ERROR_CODE_UNAUTHORIZED`), no redirect. |
| D4 | Customer tokens after transfer-back | No revocation. The tokens expire after the normal OAuth TTL. |
| D5 | Generic OAuth token endpoint | The Storefront API `/token` endpoint accepts only `password` and `refresh_token` (`OauthToken::ALLOWED_GRANT_TYPES`). The module does not change this list. Other code can call `OauthClient::processAccessTokenRequest()` with any configured grant, so the grant protects itself. |
| D6 | Session (handoff) token | Expires on the first grant attempt, whatever the result. Consumption is one conditional `UPDATE`, so concurrent exchanges give exactly one success. When the context read (D14) fails, the processor returns `401` and does not call the grant. The context read finds only sessions of an active Storefront API connection. So a token of a Yves connection or of an inactive connection is not consumed through the Storefront API. The grant also rejects these tokens. |
| D7 | Grant type | Dedicated `punchout_session` grant, modelled on `customer_impersonation`. `password` is not possible, because the PunchOut buyer has no password. `customer_impersonation` is rejected: it is an agent feature, its token carries the `customer_impersonation` scope, and it would make PunchOut depend on the agent OAuth plugins. The dedicated grant checks the handoff token itself, so the processor never handles a customer reference. |
| D8 | Security headers | Documented for the frontend host. Not implemented in the module. |
| D9 | Out of scope | cXML `operation=inspect`. Blocking checkout or cart edits for PunchOut carts. |
| D10 | OCI entry point | API first. The eProcurement system posts the OCI login to the Storefront API. The API redirects the browser to the frontend with a one-time session token. The frontend does not receive the OCI credentials. Reasons: the API reuses `processPunchoutOciStartRequest()`; the only new business logic is the channel check and the OCI session token, which both channels share; `HOOK_URL` is checked on the server (`https://` only) as today; OCI and cXML use the same handoff and grant; the frontend needs no server part to read POST forms; the plain route shares the route file of the cXML setup endpoint. Rejected alternative: frontend first, where the frontend receives the OCI login and sends the credentials to an API resource. Other platforms: Intershop changed from frontend first to API first in ICM 7.10.41.3. |
| D11 | OCI HTTP method | POST only for the Storefront API, for security. Credentials in a GET query string go to the browser history, the server logs and the `Referer` header. The route accepts only POST. A GET request gets `405`. The `readme.md` documents this rule for eProcurement system admins. Yves connections keep the `POST` / `GET` choice. |
| D12 | Channel | One flag `isApi` for each connection, for both protocols, in the connection configuration JSON (no migration, minor release). The Back Office shows it as a radio group "Yves" (default) / "Storefront API". Existing connections have no key and read as Yves. |
| D13 | Channel check | Zed checks the channel. The Storefront API controllers set `isApiRequest = true` on the request transfer. The Yves controllers set `isApiRequest = false` explicitly. A missing `isApiRequest` (`null`, for example from a project caller) reads as `false` (Yves). The Yves cXML start (`startPunchoutCxmlSession()`) accepts only a cXML session of a Yves connection. A mismatch with `connection.isApi` gets the response for an unknown connection. The log entry says that the `isApi` flag does not match. |
| D14 | Session context read | The `punchout-sessions` processor reads the session context (cart UUID, store, protocol) before the grant, with the new Client method `getPunchoutSessionByToken()`. In Zed it uses the existing `PunchoutGatewayRepository::findValidPunchoutSessionByToken()`. Then the grant consumes the token. `PunchoutGatewayRepository::findPunchoutSessionByToken()` (no production caller today) is removed, together with its two tests in `PunchoutGatewayRepositoryTest`. The repository is not public API. The session row stays after the exchange, because the quote expander and the transfer-back need it. |
| D15 | Session token settings | Protocol-neutral: `getSessionTokenValidityInSeconds()` and `getSessionTokenLength()` apply to cXML and OCI. The old `getCxml*()` methods delegate and are deprecated. In the configuration YAML the group `session` (name "cXML Session") and the setting `token_length` get protocol-neutral `name` and `description`. The keys stay, so stored values stay. `getSessionTokenLength()` is the number of random bytes. The token has two hex characters for each byte (`bin2hex()`). The YAML maximum changes from 128 to 127, because `session_token` is `VARCHAR(255)`. |
| D16 | Configuration key bugfix | The key constants change to the keys that the YAML produces (`integrations:punchout:…`). Values that the Back Office saved after commit `eb8372d` are already under these keys and take effect after the fix. No migration of values that were stored under the old keys (`punchout_gateway:…`). The GitHub release notes of the module version (linked from `CHANGELOG.md`) tell admins to save these settings again. |
| D17 | Tests and CI | Functional tests and Storefront API tests only, no unit tests. All automated tests are in the module. The module CI runs them. In addition, a manual end-to-end check uses the demo pages of the demo shop. The project gate `api:contract:coverage` also checks the resources (project CI, not module CI). |
| D18 | Frontend start URL validation | Only the Back Office form validates the URL (`https://` only). The Facade and the entity manager do not validate it. The demo console saves its Storefront API connections through the project `PunchoutDemoConnectionCreator` (entity manager, the same path as `createPunchoutConnection()`) with the local `http://` URL of the demo frontend page. |

### 2.2 Module Scope

- New modules: none.
- New layer in an existing module: `Glue/PunchoutGateway` in `spryker-eco/punchout-gateway` (controllers, API Platform processor and provider, cart attributes mapper plugin).
- Existing modules to change:
  - `spryker-eco/punchout-gateway` (minor release):
    - `Shared`: transfer additions; configuration key constants fixed (D16); new configuration JSON keys `isApi`, `frontendStartUrl`; grant type constant.
    - `Service`: transfer-back form data builder and cXML setup response builder, moved from Yves.
    - `Client`: `getPunchoutSessionByToken()`.
    - `Zed/Business`: channel check, start URL resolver, shared session token generator, token consumer, OCI token issuance, OAuth grant type `PunchoutSessionGrantType`.
    - `Zed/Persistence`: atomic token consumption; `PunchoutConnectionMapper` maps `isApi` and `frontendStartUrl`; `findPunchoutSessionByToken()` removed.
    - `Zed/Communication`: connection form (radio group, frontend start URL field and validation, OCI method), connection table (column "Channel"), view page, new gateway action, 3 OAuth plugins.
    - `Zed` dependency provider: `OauthCustomerConnectorFacade` (new). The Customer facade is already provided.
    - `Zed` config: protocol-neutral session token methods (D15).
    - `assets/Zed/js/modules/main.js`: new channel toggle (show the frontend start URL field and make it mandatory for "Storefront API"; hide the OCI GET choice). `create.js` and `edit.js` call it, as they call `initProtocolTypeToggle()` today.
    - `data/translation/Zed/en_US.csv`, `de_DE.csv`: new Back Office labels and validation messages.
    - `resources/configuration/punchout_gateway.configuration.yml`: protocol-neutral group name and descriptions (keys unchanged).
    - `resources/api/storefront`: `punchout-sessions.resource.yml`, `punchout-cart-transfers.resource.yml`, `carts.resource.yml` (extension).
    - `readme.md`: new section "Headless integration" (FR8, FR9, D11).
    - `Yves`: the controllers set `isApiRequest = false`; `PunchoutFormDataBuilder`, the form handler plugins and `CxmlResponseBuilder` delegate to the moved Service code. No behaviour change.
    - `composer.json`: `spryker-shop/customer-page` stays in `require`, because `Yves\...\Model\LoginModel` imports its classes. `spryker-shop/cart-page` (no PHP import, listed in `dependency.json` as "Adds a widget to the cart page") moves to `suggest`, and `dependency.json` removes it from `include` (an `include` entry declares a required dependency; only `suggest` marks it optional). The release note and the readme widget step tell Yves projects to require `spryker-shop/cart-page` themselves. New `require` entries: `spryker/oauth`, `spryker/oauth-extension`, `spryker/oauth-customer-connector`, `spryker/api-platform`, `spryker/carts-rest-api`, `spryker/carts-rest-api-extension`, `league/oauth2-server`. `spryker/customer` and `spryker/quote` are already required.
    - `codeception.yml`, `.github/workflows/ci.yml`: Client and Glue suites, Storefront API tests, test run with a database service (D17).
- Spryker modules that the module uses (no change): `oauth`, `oauth-extension`, `oauth-customer-connector`, `api-platform`, `carts-rest-api`, `carts-rest-api-extension`, `quote`, `customer`. `glue-storefront-api-application` is the runtime application of the plain routes. The module calls no class of it directly.
- Demo shop (`spryker/suite`), wiring only:
  - `src/Pyz/Oauth/src/Pyz/Zed/Oauth/OauthDependencyProvider.php`: grant, user provider and scope provider plugins.
  - `src/Pyz/CartsRestApi/src/Pyz/Glue/CartsRestApi/CartsRestApiDependencyProvider.php`: `PunchoutRestCartAttributesMapperPlugin`.
  - `config/GlueStorefront/routes/punchout_gateway.php`: route file for the plain controllers.
  - `src/Pyz/PunchoutGateway/src/Pyz/Zed/PunchoutGateway/Communication/Console/PunchoutDemoConnectionCreateConsole.php` and `Business/DemoConnection/PunchoutDemoConnectionCreator.php`: two more demo connections (cXML and OCI) with the channel "Storefront API" and the local `http://` URL of the demo frontend page (D18). They need a new `sender_identity` and a new OCI `request_url` (for example `/punchout-gateway/oci/demo-api`), because of the unique constraints. The existing demo connections use `MyNewIdentity` and `/punchout-gateway/oci/demo`.
  - `public/Yves/`: two standalone demo pages, one for the eProcurement system simulator and one for the headless frontend.

### 2.3 Technical Constraints

- Yves is not deployed. No Yves session, widget or security firewall is available.
- The Storefront API application uses API Platform. JSON:API is the default format. The XML and form-urlencoded protocol endpoints do not fit API Platform resources.
- The frontend host sets the response security headers (CSP `form-action`, `frame-ancestors`, `Referrer-Policy`). The module documents them and does not implement them.
- No database migration. Token consumption reuses `spy_punchout_session.valid_to`. The channel and the frontend start URL are keys in `spy_punchout_connection.configuration`.
- The public API change is additive. Existing connections have the channel Yves, and the module behaves as today for them. Internal change: a repository method is removed (not public API, D14). Bugfix: the values of three configuration key constants are fixed (D16); see the release note. Packaging: `spryker-shop/cart-page` moves to `suggest`. The release type of the module is minor.
- PHP `>=8.3`.

### 2.4 Module Dependency Graph

```mermaid
flowchart TB
    PG["PunchoutGateway<br/>(spryker-eco, UPDATED, minor)"]
    OAUTH["Oauth"]
    OEXT["OauthExtension"]
    OCC["OauthCustomerConnector"]
    CUST["Customer"]
    QUOTE["Quote"]
    CRA["CartsRestApi"]
    CRAE["CartsRestApiExtension"]
    API["ApiPlatform"]
    PYZ["Suite project wiring<br/>(no release)"]

    PG -.->|"Provides:<br/>PunchoutSessionOauthGrantTypeConfigurationProviderPlugin<br/>PunchoutSessionOauthUserProviderPlugin<br/>PunchoutSessionOauthScopeProviderPlugin"| OAUTH
    PG -->|"Implements:<br/>OauthGrantTypeConfigurationProviderPluginInterface<br/>OauthUserProviderPluginInterface<br/>OauthScopeProviderPluginInterface"| OEXT
    PG -.->|"Uses:<br/>OauthClient::processAccessTokenRequest()<br/>Zed GrantTypeInterface, UserRepositoryInterface"| OAUTH
    PG -.->|"Uses:<br/>OauthCustomerConnectorFacade::getCustomerImpersonationOauthUser()<br/>OauthCustomerConnectorFacade::getScopes()"| OCC
    PG -.->|"Uses:<br/>CustomerFacade::getCustomerByCriteria()"| CUST
    PG -.->|"Provides (existing):<br/>PunchoutSessionQuoteExpanderPlugin"| QUOTE
    PG -.->|"Uses:<br/>CartsRestApiClient::findQuoteByUuid()"| CRA
    PG -.->|"Provides:<br/>PunchoutRestCartAttributesMapperPlugin"| CRA
    PG -->|"Implements:<br/>RestCartAttributesMapperPluginInterface"| CRAE
    PG -.->|"Uses:<br/>State\Processor\AbstractStorefrontProcessor<br/>State\Provider\AbstractStorefrontProvider"| API
    PYZ -.->|"Uses:<br/>PunchoutGateway plugins, routes, demo connections"| PG

    style PG fill:lightblue,stroke:#000,color:#000
    style OAUTH fill:white,stroke:#000,color:#000
    style OEXT fill:white,stroke:#000,color:#000
    style OCC fill:white,stroke:#000,color:#000
    style CUST fill:white,stroke:#000,color:#000
    style QUOTE fill:white,stroke:#000,color:#000
    style CRA fill:white,stroke:#000,color:#000
    style CRAE fill:white,stroke:#000,color:#000
    style API fill:white,stroke:#000,color:#000
    style PYZ fill:white,stroke:#000,color:#000
```

### 2.5 Database Schema

No schema change. The diagram shows the existing tables and the columns that the feature uses.

```mermaid
erDiagram
    SPY_PUNCHOUT_CONNECTION ||--o{ SPY_PUNCHOUT_SESSION : "has"
    SPY_PUNCHOUT_SESSION }o--|| SPY_QUOTE : "belongs to"
    SPY_PUNCHOUT_CONNECTION {
        INTEGER id_punchout_connection PK "Auto-increment"
        INTEGER fk_store FK "Store - indexed"
        VARCHAR protocol_type "cxml or oci"
        VARCHAR request_url UK "OCI path, unique with protocol_type"
        VARCHAR sender_identity UK "cXML sender identity"
        BOOLEAN is_active "Used by the active-connection checks"
        LONGVARCHAR configuration "JSON, new keys isApi, frontendStartUrl"
    }
    SPY_PUNCHOUT_SESSION {
        INTEGER id_punchout_session PK "Auto-increment"
        INTEGER fk_quote FK "PunchOut cart - indexed"
        INTEGER fk_customer FK "Buyer"
        INTEGER fk_punchout_connection FK "Connection, gives store and protocol"
        VARCHAR session_token UK "One-time handoff token, now also for OCI"
        VARCHAR buyer_cookie "cXML only, used by deleteExistingSession()"
        TIMESTAMP valid_to "Token expiry, set to now on consumption"
        LONGVARCHAR browser_form_post_url "cXML BrowserFormPostUrl or OCI HOOK_URL"
        CLOB session_data "PunchoutSessionData JSON"
        TIMESTAMP created_at "timestampable"
        TIMESTAMP updated_at "timestampable"
    }
```

- Schema file: `src/SprykerEco/Zed/PunchoutGateway/Persistence/Propel/Schema/spy_punchout_gateway.schema.xml` (no change).
- `configuration` JSON keys:
  - `isApi`: boolean. A missing key means `false` (Yves).
  - `frontendStartUrl`: string, absolute URL. The Back Office form allows only `https://` (D18). Stored only when `isApi = true`.
- Token consumption is one conditional update: set `valid_to` to now where `session_token` matches and `valid_to` is in the future. One affected row means "consumed by this call". Zero rows means "unknown, expired or already used".
- The session row and the token stay after consumption. The quote expander and the transfer-back need the row. `SessionCreator::deleteExistingSession()` deletes the earlier cXML session with the same buyer cookie. An OCI login adds a new row. With the new OCI token, `deleteExistingSession()` calls `deletePunchoutSessionByToken()` with a fresh token, so in practice no row is deleted.
- The OCI login now writes `session_token` and `valid_to`. Before, both columns were `NULL` for OCI.

### 2.6 Transfers and Transfer Object Domain Model Diagram

```mermaid
classDiagram
    class PunchoutConnection {
        +string storeName
        +string protocolType
        +bool allowIframe
        +bool isApi
        +string frontendStartUrl
    }
    class PunchoutCxmlSetupRequest {
        +string rawXml
        +array httpHeaders
        +bool isApiRequest
    }
    class PunchoutOciLoginRequest {
        +string requestUrl
        +string formMethod
        +string[] formData
        +bool isApiRequest
    }
    class PunchoutSessionStartRequest {
        +string sessionToken
    }
    class PunchoutSessionStartResponse {
        +bool isSuccess
        +string errorMessage
        +Customer customer
        +string storeName
        +string redirectUrl
        +Quote quote
        +PunchoutSession punchoutSession
    }
    class PunchoutSession {
        +int idQuote
        +int idCustomer
        +PunchoutConnection connection
        +string sessionToken
        +string validTo
        +string browserFormPostUrl
    }
    class OauthRequest {
        +string grantType
        +string punchoutSessionToken
    }
    class OauthUser {
        +string grantType
        +string punchoutSessionToken
        +string customerReference
        +string userIdentifier
        +bool isSuccess
    }
    class PunchoutFormData {
        +string actionUrl
        +string formTarget
        +string[] fields
    }
    class Quote {
        +PunchoutSession punchoutSession
    }
    class RestCartsAttributes {
        +bool isPunchout
        +string punchoutProtocol
    }

    PunchoutCxmlSetupRequest ..> PunchoutConnection : checks (isApi)
    PunchoutOciLoginRequest ..> PunchoutConnection : checks (isApi)
    PunchoutSessionStartRequest ..> PunchoutSessionStartResponse : maps to
    PunchoutSessionStartResponse --> PunchoutSession : may contain
    PunchoutSession --> PunchoutConnection : contains
    OauthRequest ..> OauthUser : maps to (punchoutSessionToken)
    Quote --> PunchoutSession : existing
    PunchoutSession ..> RestCartsAttributes : maps to (protocolType)
    PunchoutSession ..> PunchoutFormData : maps to (browserFormPostUrl)
```

- Transfer file: `src/SprykerEco/Shared/PunchoutGateway/Transfer/punchout_gateway.transfer.xml`.
- New properties:
  - `PunchoutConnection.isApi`, `PunchoutConnection.frontendStartUrl`: the channel and the frontend start URL (D2, D12). `PunchoutConnectionMapper` maps them to and from the `configuration` JSON.
  - `PunchoutCxmlSetupRequest.isApiRequest`, `PunchoutOciLoginRequest.isApiRequest`: the channel of the request (D13). The Storefront API controllers set `true`, the Yves controllers set `false`.
  - `PunchoutSessionStartResponse.punchoutSession`: the session of the read or consumed token. The Storefront API reads `punchoutSession.connection.protocolType`, `storeName` and `quote.uuid` from the response.
  - `OauthRequest.punchoutSessionToken`, `OauthUser.punchoutSessionToken`: the grant parameter `punchout_session_token`. The processor sets `OauthRequest.punchoutSessionToken` from the `sessionToken` attribute. `GrantTypeExecutor` sends `OauthRequest::toArray()` (snake_case keys) as the parsed body. The OAuth user repository fills `OauthUser` from it with `fromArray()`. The module declares the property on both transfers in its own transfer XML.
  - `RestCartsAttributes.isPunchout`, `RestCartsAttributes.punchoutProtocol`: read-only cart attributes (FR7). `punchoutProtocol` is `cxml`, `oci` or `null`.
- `OauthUser.userIdentifier` exists in `Oauth`. `OauthUser.customerReference` exists in `OauthCustomerConnector` (also in `OauthCompanyUser`), not in `Oauth`. The module declares `customerReference` in its own transfer XML. The user provider plugin sets `customerReference` before it delegates to `OauthCustomerConnectorFacade`.
- Existing transfers are reused for the token: `PunchoutSessionStartRequest` and `PunchoutSessionStartResponse`. The solution design proposed the new transfers `PunchoutSessionToken` and `PunchoutSessionResponse`. They are not necessary.
- API Platform generates the resource classes `Generated\Api\Storefront\PunchoutSessionsStorefrontResource` and `PunchoutCartTransfersStorefrontResource` from the resource files (`name: PunchoutSessions`, `name: PunchoutCartTransfers`). They are not transfers.

### 2.7 Component Structure

New and changed components in `spryker-eco/punchout-gateway`:

| Layer | Component | New / changed |
|---|---|---|
| Shared | `punchout_gateway.transfer.xml`: new properties (see 2.6) | Changed |
| Shared | `PunchoutGatewayConfig`: key constants fixed (D16), `GRANT_TYPE_PUNCHOUT_SESSION`, `CONFIGURATION_KEY_IS_API`, `CONFIGURATION_KEY_FRONTEND_START_URL`, `FRONTEND_START_URL_SESSION_PARAMETER`, new error messages | Changed |
| Service | `PunchoutGatewayService::buildPunchoutFormData()`, `buildCxmlSetupResponseXml()` (logic moved from Yves) | New |
| Client | `PunchoutGatewayClient::getPunchoutSessionByToken()` | New |
| Zed Business | Channel checker, start URL resolver, shared session token generator, token consumer | New |
| Zed Business | `PunchoutGatewayFacade`: `consumePunchoutSessionToken()`, `getPunchoutSessionByToken()` | New |
| Zed Business | `PunchoutCxmlSetupRequestProcessor` (channel check after the connection lookup, same `ERROR_CONNECTION_NOT_FOUND` response), `CxmlPunchoutResponseExpander` (start URL resolver), `CxmlPunchoutSessionResolver` and `OciPunchoutSessionResolver` (token generator), `PunchoutOciLoginProcessor` (channel check next to the method check, start URL resolver), `PunchoutSessionStarter` (Yves cXML start: accepts only a cXML session of a Yves connection) | Changed |
| Zed Business | `League\Grant\PunchoutSessionGrantType` | New |
| Zed Persistence | Entity manager: atomic token consumption. `PunchoutConnectionMapper`: `isApi`, `frontendStartUrl`. Repository: `findPunchoutSessionByToken()` removed | Changed |
| Zed Communication | `GatewayController::getPunchoutSessionByTokenAction()`, 3 OAuth plugins | New |
| Zed Communication | `PunchoutConnectionFormType` (radio group, URL field, validation), `PunchoutOciConfigurationFormType` (method for Storefront API), `PunchoutConnectionTable` (column "Channel"), view page | Changed |
| Zed config | `getSessionTokenValidityInSeconds()`, `getSessionTokenLength()`; `getCxml*()` deprecated | Changed |
| Zed DependencyProvider | `OauthCustomerConnectorFacade` | Changed |
| Glue | `PunchoutGatewayConfig`, `PunchoutGatewayFactory`, `PunchoutGatewayDependencyProvider` (Client, Service, `OauthClient`, `CartsRestApiClient`) | New |
| Glue | `Controller\CxmlSetupController`, `Controller\OciLoginController` (plain Symfony routes) | New |
| Glue | `Api\Storefront\Processor\PunchoutSessionsStorefrontProcessor`, `Api\Storefront\Provider\PunchoutCartTransfersStorefrontProvider` | New |
| Glue | `Plugin\CartsRestApi\PunchoutRestCartAttributesMapperPlugin` | New |
| resources | `resources/api/storefront/punchout-sessions.resource.yml`, `punchout-cart-transfers.resource.yml`, `carts.resource.yml` (extension); configuration YAML texts and token length maximum | New / changed |
| assets, data, packaging, docs | `assets/Zed/js/modules/main.js`, `create.js`, `edit.js`, translation CSVs, `readme.md`, `composer.json`, `dependency.json`, `codeception.yml`, `.github/workflows/ci.yml` | Changed |
| Yves | `CxmlController`, `OciController`: set `isApiRequest = false`. `PunchoutFormDataBuilder`, form handler plugins, `CxmlFormFieldBuilder`, `OciFormFieldBuilder`, cXML response builder: delegate to the Service | Changed |

#### 2.7.1 cXML setup

```mermaid
sequenceDiagram
    actor P as eProcurement system (external)
    participant C as PunchoutGateway CxmlSetupController
    participant PC as PunchoutGatewayClient
    participant ZG as Zed Gateway
    participant PF as PunchoutGatewayFacade
    participant PS as PunchoutGatewayService
    participant DB as Database

    P->>C: POST /punchout-cxml-setup/{connectionSlug} (cXML PunchOutSetupRequest)
    C->>PC: processPunchoutCxmlSetupRequest() (isApiRequest = true)
    PC->>ZG: ZedRequestClient: /punchout-gateway/gateway/process-punchout-cxml-setup-request
    ZG->>PF: processPunchoutCxmlSetupRequest()
    PF->>DB: read connection, check secret and channel, write quote and session (token, valid_to)
    PF-->>C: PunchoutSetupResponse (startPageUrl = connection frontendStartUrl with session token)
    C->>PS: buildCxmlSetupResponseXml()
    C-->>P: 200 cXML PunchOutSetupResponse (StartPage), or 401 cXML error status
```

A channel mismatch or a missing `frontendStartUrl` gives the same error status as an unknown sender identity. The log entry gives the reason. The error document has the cXML `Status@code` `500`, and the HTTP status is `401` (as in Yves). The Storefront API controller does not add a base URL to `startPageUrl`, because the frontend start URL is already absolute. (The Yves controller adds the Yves base URL to its relative start URL.)

#### 2.7.2 OCI login

```mermaid
sequenceDiagram
    actor B as Buyer browser
    participant C as PunchoutGateway OciLoginController
    participant PC as PunchoutGatewayClient
    participant ZG as Zed Gateway
    participant PF as PunchoutGatewayFacade
    participant DB as Database

    B->>C: POST /punchout-gateway/oci/{connectionSlug} (USERNAME, PASSWORD, HOOK_URL)
    C->>PC: processPunchoutOciStartRequest() (isApiRequest = true)
    PC->>ZG: ZedRequestClient: /punchout-gateway/gateway/process-punchout-oci-start-request
    ZG->>PF: processPunchoutOciLoginRequest()
    PF->>DB: read connection and credential, check channel, write quote and session (token, valid_to)
    PF-->>C: PunchoutSessionStartResponse (redirectUrl = connection frontendStartUrl with session token)
    alt success
        C-->>B: 302 {frontendStartUrl}?session={token}
    else failure
        C-->>B: 401 empty body
    end
```

The route accepts only POST (D11). A GET request gets `405` from the router.

#### 2.7.3 Session token exchange

```mermaid
sequenceDiagram
    actor S as Headless frontend
    participant R as PunchoutSessionsStorefrontProcessor
    participant PC as PunchoutGatewayClient
    participant OC as OauthClient
    participant ZG as Zed Gateway
    participant OF as OauthFacade
    participant UP as PunchoutSessionOauthUserProviderPlugin
    participant PF as PunchoutGatewayFacade
    participant OCC as OauthCustomerConnectorFacade
    participant DB as Database

    S->>R: POST /punchout-sessions {sessionToken}
    R->>PC: getPunchoutSessionByToken()
    PC->>ZG: ZedRequestClient: /punchout-gateway/gateway/get-punchout-session-by-token
    ZG->>PF: getPunchoutSessionByToken()
    PF->>DB: read valid session, quote UUID, store, protocol
    PF-->>R: PunchoutSessionStartResponse (context)
    R->>OC: processAccessTokenRequest() (grantType punchout_session, punchoutSessionToken)
    OC->>ZG: ZedRequestClient: /oauth/gateway/process-access-token-request
    ZG->>OF: processAccessTokenRequest()
    OF->>UP: getUser()
    UP->>PF: consumePunchoutSessionToken()
    PF->>DB: expire token (1 conditional update), read session and customer
    PF-->>UP: PunchoutSessionStartResponse (customer)
    UP->>OCC: getCustomerImpersonationOauthUser()
    OCC-->>UP: OauthUser (userIdentifier)
    OF-->>R: OauthResponse (access token, refresh token)
    R-->>S: 201 {accessToken, refreshToken, tokenType, expiresIn, cartId, storeName, protocol}
```

The processor reads the context first, because the OAuth response carries only tokens (D14). The token expires in the first step of `consumePunchoutSessionToken()`, whatever the result of the later steps (D6). A failed context read or a failed grant (`OauthResponse.isValid = false`) gives `401` with one generic error (`4801`). A missing `sessionToken` gives `422`. The processor throws the API exception with code `4801` itself, because the public resource has no `securityCode`. The processor does not set `OauthRequest.glueAuthenticationRequestContext`. With a context, `RequestExecutor` resolves only `OauthRequestGrantTypeConfigurationProviderPlugin`s, and the grant is not found (`unsupported_grant_type`).

#### 2.7.4 Cart transfer-back

```mermaid
sequenceDiagram
    actor S as Headless frontend
    participant R as PunchoutCartTransfersStorefrontProvider
    participant CC as CartsRestApiClient
    participant ZG as Zed Gateway
    participant DB as Database
    participant PS as PunchoutGatewayService
    actor P as eProcurement system (external)

    S->>R: GET /punchout-cart-transfers/{cartId} (Bearer)
    R->>CC: findQuoteByUuid() (uuid, customerReference, customer)
    CC->>ZG: ZedRequestClient: /carts-rest-api/gateway/find-quote-by-uuid
    ZG->>DB: QuoteFacade::findQuoteByUuid(), Quote QuoteReader runs PunchoutSessionQuoteExpanderPlugin
    CC-->>R: QuoteResponse (quote with punchoutSession)
    R->>R: check quote.customerReference = token customer (else 404 4802)
    R->>PS: buildPunchoutFormData()
    R-->>S: 200 {actionUrl, formTarget, fields}
    S->>P: browser form POST to actionUrl (cXML PunchOutOrderMessage or OCI fields)
```

No quote, no read permission, or a quote that another customer owns (`quote.customerReference` differs from the token customer; this includes shared carts) gives `404`. A quote without a PunchOut session or with an unsupported protocol gives `422`.

#### 2.7.5 Cart read with PunchOut attributes

```mermaid
sequenceDiagram
    actor S as Headless frontend
    participant CR as CartsRestApi Api\Storefront\Provider\CartsStorefrontProvider
    participant M as CartsRestApi StorefrontCartMapper
    participant MP as PunchoutRestCartAttributesMapperPlugin

    S->>CR: GET /carts/{cartId} (Bearer)
    CR->>M: map quote to resource
    M->>MP: mapQuoteTransferToRestCartAttributesTransfer()
    CR-->>S: 200 cart with isPunchout, punchoutProtocol
```

#### 2.7.6 Back Office connection save

```mermaid
sequenceDiagram
    actor U as Back Office user
    participant EC as PunchoutGateway EditController
    participant PF as PunchoutGatewayFacade
    participant DB as Database

    U->>EC: POST connection form (channel, frontendStartUrl, protocol settings)
    Note over U,EC: JS shows the URL field and marks it required for "Storefront API"
    EC->>EC: form validation (URL mandatory and https for "Storefront API")
    EC->>PF: updatePunchoutConnection()
    PF->>DB: write connection, configuration JSON with isApi and frontendStartUrl
```

`CreateController` and `createPunchoutConnection()` follow the same flow.

### 2.8 Module API Design

#### Configuration

| Class | Member | Description |
|---|---|---|
| `Shared\PunchoutGatewayConfig` | `CONFIGURATION_KEY_ENABLE_LOGGING = 'integrations:punchout:logging:enable_logging'` | Fixed value (D16). |
| `Shared\PunchoutGatewayConfig` | `CONFIGURATION_KEY_CXML_SESSION_START_URL_VALIDITY_IN_SECONDS = 'integrations:punchout:session:start_url_validity_in_seconds'` | Fixed value (D16). The constant name stays for BC. |
| `Shared\PunchoutGatewayConfig` | `CONFIGURATION_KEY_CXML_SESSION_TOKEN_LENGTH = 'integrations:punchout:session:token_length'` | Fixed value (D16). The constant name stays for BC. |
| `Shared\PunchoutGatewayConfig` | `CONFIGURATION_KEY_IS_API = 'isApi'`, `CONFIGURATION_KEY_FRONTEND_START_URL = 'frontendStartUrl'` | Keys in the connection configuration JSON. |
| `Shared\PunchoutGatewayConfig` | `GRANT_TYPE_PUNCHOUT_SESSION = 'punchout_session'` | OAuth grant type identifier. |
| `Shared\PunchoutGatewayConfig` | `FRONTEND_START_URL_SESSION_PARAMETER = 'session'` | Query parameter of the session token in the frontend start URL. |
| `Shared\PunchoutGatewayConfig` | `ERROR_CONNECTION_CHANNEL_MISMATCH`, `ERROR_FRONTEND_START_URL_MISSING` | Log messages: the `isApi` flag of the connection does not match the request; the Storefront API connection has no frontend start URL. |
| `Zed\PunchoutGatewayConfig` | `getSessionTokenValidityInSeconds(): int` | Validity of the session token for cXML and OCI. Reads the existing key. Default 600. |
| `Zed\PunchoutGatewayConfig` | `getSessionTokenLength(): int` | Length of the session token for cXML and OCI. Reads the existing key. Default 32. |
| `Zed\PunchoutGatewayConfig` | `getCxmlSessionStartUrlValidityInSeconds()`, `getCxmlSessionTokenLength()` | `@deprecated`. Delegate to the new methods. |
| `Glue\PunchoutGatewayConfig` | `getCxmlSetupRoutePaths(): array<string>`, `getOciLoginRoutePath(): string` | Paths of the plain routes. Defaults: `/punchout-cxml-setup`, `/punchout-cxml-setup/{connectionSlug}`, `/punchout-gateway/oci/{connectionSlug}` (same placeholder and slug requirement as the Yves routes in `PunchoutGatewayRouteProviderPlugin`). The OCI connection is found by the full request path. |
| `resources/configuration/punchout_gateway.configuration.yml` | groups `logging`, `session` | Group `session`: `name` "PunchOut Session" (today "cXML Session"), protocol-neutral descriptions. `token_length`: maximum 127 (D15). Keys unchanged. |

#### Zed Facade `PunchoutGatewayFacadeInterface`

```php
/**
 * Specification:
 * - Requires `PunchoutSessionStartRequestTransfer.sessionToken`.
 * - Expires the session token in one atomic conditional update (`valid_to` = now, only when `valid_to` is in the future).
 * - Returns `isSuccess=false` with a generic error when no row was updated (unknown, expired or used token).
 * - Returns `isSuccess=false` when the connection of the session is not a Storefront API connection (`isApi = false`) or is inactive. The token stays expired.
 * - Resolves the customer of the session with `CustomerFacade::getCustomerByCriteria()`.
 * - Returns `isSuccess=false` when the customer is not found. The token stays expired.
 * - Returns `isSuccess=true` with `customer`, `storeName` and `punchoutSession`.
 *
 * @api
 */
public function consumePunchoutSessionToken(
    PunchoutSessionStartRequestTransfer $punchoutSessionStartRequestTransfer,
): PunchoutSessionStartResponseTransfer;

/**
 * Specification:
 * - Requires `PunchoutSessionStartRequestTransfer.sessionToken`.
 * - Finds the PunchOut session by token. Only a session with `valid_to` in the future and an active Storefront API connection (`isApi = true`) is found.
 * - Does not change the session.
 * - Returns `isSuccess=false` when no session is found.
 * - Returns `isSuccess=true` with `punchoutSession` (incl. `connection.protocolType`), `storeName` and `quote` (`uuid`).
 *
 * @api
 */
public function getPunchoutSessionByToken(
    PunchoutSessionStartRequestTransfer $punchoutSessionStartRequestTransfer,
): PunchoutSessionStartResponseTransfer;
```

Changed behaviour of existing Facade methods (specification additions):

- All channel checks: a missing `isApiRequest` (`null`) reads as `false` (D13).
- `startPunchoutCxmlSession()` (Yves cXML start):
  - Returns the error response when the session belongs to a Storefront API connection or is not a cXML session. Before this change, OCI sessions had no token, so the check was not necessary.
- `processPunchoutCxmlSetupRequest()`:
  - Returns the error response for an unknown sender identity when `connection.isApi` differs from `PunchoutCxmlSetupRequest.isApiRequest`. Logs `ERROR_CONNECTION_CHANNEL_MISMATCH`.
  - For a Storefront API connection, `startPageUrl` is `{connection.frontendStartUrl}?session={token}`. Returns an error response and logs `ERROR_FRONTEND_START_URL_MISSING` when the URL is empty.
  - For a Yves connection, `startPageUrl` stays `/punchout-cxml-start?session={token}`.
- `processPunchoutOciLoginRequest()`:
  - Returns `ERROR_CONNECTION_NOT_FOUND` when `connection.isApi` differs from `PunchoutOciLoginRequest.isApiRequest`. Logs `ERROR_CONNECTION_CHANNEL_MISMATCH`.
  - Generates a session token and `valid_to` for the OCI session, with `getSessionTokenLength()` and `getSessionTokenValidityInSeconds()`.
  - For a Storefront API connection, `redirectUrl` is `{connection.frontendStartUrl}?session={token}`. Returns an error response and logs `ERROR_FRONTEND_START_URL_MISSING` when the URL is empty.
  - For a Yves connection, `redirectUrl` stays `getOciDefaultStartUrl()`.
- `createPunchoutConnection()`, `updatePunchoutConnection()`, `findPunchoutConnectionById()`, `getPunchoutConnectionCollection()`: persist and return `isApi` and `frontendStartUrl`.

#### Client `PunchoutGatewayClientInterface`

```php
/**
 * Specification:
 * - Makes a Zed request.
 * - Returns the PunchOut session context of a valid token. See `PunchoutGatewayFacadeInterface::getPunchoutSessionByToken()`.
 *
 * @api
 */
public function getPunchoutSessionByToken(
    PunchoutSessionStartRequestTransfer $punchoutSessionStartRequestTransfer,
): PunchoutSessionStartResponseTransfer;
```

Gateway: `GatewayController::getPunchoutSessionByTokenAction()`, path `/punchout-gateway/gateway/get-punchout-session-by-token`.

#### Service `PunchoutGatewayServiceInterface`

```php
/**
 * Specification:
 * - Selects the protocol by `QuoteTransfer.punchoutSession.punchoutData` (`cxmlSetupRequest` or `ociLoginRequest`), as the Yves form handler plugins do.
 * - For `cxml`: returns `actionUrl` = `browserFormPostUrl`, `fields` = [`cxml-urlencoded` => PunchOutOrderMessage].
 * - For `oci`: returns `actionUrl` = `HOOK_URL` and the mapped OCI fields.
 * - For `oci`: sets `formTarget` from the OCI login field `~TARGET` (unchanged behaviour). For `cxml`, `formTarget` stays empty.
 * - Returns `null` when the quote has no PunchOut session or the protocol is not supported.
 * - Project Yves form handler plugins (`PunchoutFormHandlerPluginInterface`) do not apply to this method.
 *
 * @api
 */
public function buildPunchoutFormData(QuoteTransfer $quoteTransfer): ?PunchoutFormDataTransfer;

/**
 * Specification:
 * - Builds the cXML `PunchOutSetupResponse` document from the transfer.
 * - Builds a success document with `StartPage` when `isSuccess=true`.
 * - Builds a status document with `statusCode` and `statusText` when `isSuccess=false`.
 *
 * @api
 */
public function buildCxmlSetupResponseXml(PunchoutSetupResponseTransfer $punchoutSetupResponseTransfer): string;
```

#### Plugins

| Plugin | Interface | Registered in | Specification |
|---|---|---|---|
| `Zed\...\Communication\Plugin\Oauth\PunchoutSessionOauthGrantTypeConfigurationProviderPlugin` | `OauthGrantTypeConfigurationProviderPluginInterface` (`@deprecated`) | `OauthDependencyProvider::getGrantTypeConfigurationProviderPlugins()` | Returns identifier `punchout_session` and FQCN `PunchoutSessionGrantType`. The module uses the deprecated interface like the reference grant `customer_impersonation`, because the processor sends no `glueAuthenticationRequestContext`. Only the deprecated stack resolves the grant then (`RequestExecutor::createOauthGrantTypeConfigurationTransfer()`). |
| `Zed\...\Communication\Plugin\Oauth\PunchoutSessionOauthUserProviderPlugin` | `OauthUserProviderPluginInterface` | `OauthDependencyProvider::getUserProviderPlugins()` | `accept()`: true for grant type `punchout_session`. `getUser()`: calls `consumePunchoutSessionToken()`; on success sets `customerReference` and calls `OauthCustomerConnectorFacade::getCustomerImpersonationOauthUser()`; on failure returns `isSuccess=false`. |
| `Zed\...\Communication\Plugin\Oauth\PunchoutSessionOauthScopeProviderPlugin` | `OauthScopeProviderPluginInterface` | `OauthDependencyProvider::getScopeProviderPlugins()` | `accept()`: true for grant type `punchout_session`. `getScopes()`: returns `OauthCustomerConnectorFacade::getScopes()` (plain customer scopes, not the impersonation scopes of `getCustomerImpersonationScopes()`). |
| `Glue\...\Plugin\CartsRestApi\PunchoutRestCartAttributesMapperPlugin` | `RestCartAttributesMapperPluginInterface` | `CartsRestApiDependencyProvider::getRestCartAttributesMapperPlugins()` (Glue) | Sets `isPunchout` and `punchoutProtocol` from `QuoteTransfer.punchoutSession`. |

`PunchoutSessionGrantType` (Zed Business, `League\Grant`): extends `League\OAuth2\Server\Grant\AbstractGrant` and implements `Spryker\Zed\Oauth\Business\Model\League\Grant\GrantTypeInterface` (`GrantTypeBuilder` requires it). Follows `CustomerImpersonationGrantType`. Requires the request parameter `punchout_session_token`. Throws `invalidRequest` when the parameter is missing. Calls `UserRepositoryInterface::getUserEntityByRequest()` (Zed `Oauth`), which runs the user provider plugins. Emits `USER_AUTHENTICATION_FAILED` and throws `invalidCredentials` when the user provider returns no user.

#### Back Office

| Component | Change |
|---|---|
| `PunchoutConnectionFormType` | New field `isApi`: `ChoiceType`, expanded (radio group), label "Channel", choices "Yves" (`false`, default) and "Storefront API" (`true`). New field `frontendStartUrl`: `TextType`, label "Frontend start URL". Server-side validation: `NotBlank` and `Url` (protocol `https`) when `isApi = true`. |
| `PunchoutOciConfigurationFormType` | For `isApi = true`, the form method is `POST`. A submitted `GET` is replaced by `POST`. The OCI sub-form has no access to `isApi` today: `PunchoutConnectionFormType` passes `isApi` as a new option, or replaces `GET` with `POST` in a `PRE_SUBMIT` (or `SUBMIT`) listener. A `POST_SUBMIT` listener cannot change the data. An empty `formMethod` stays allowed (default `POST`). |
| `assets/Zed/js/modules/main.js` (called from `create.js`, `edit.js`) | Show the "Frontend start URL" field and set `required` when "Storefront API" is selected. Hide it otherwise. Hide the OCI `GET` choice for "Storefront API". |
| `PunchoutConnectionTable` | New column "Channel" ("Yves" / "Storefront API"). The table decodes `spy_punchout_connection.configuration` for each row. |
| View page (`Presentation/View/index.twig`) | Shows the channel and, for "Storefront API", the frontend start URL. |
| `data/translation/Zed/en_US.csv`, `de_DE.csv` | New labels, choices, help texts and validation messages. |

#### Storefront API endpoints

| Method and path | Type | Security | Success | Errors |
|---|---|---|---|---|
| `POST /punchout-cxml-setup`, `POST /punchout-cxml-setup/{connectionSlug}` | Plain controller, `text/xml` | Public, cXML shared secret, Storefront API connection | `200` cXML `PunchOutSetupResponse` | `401` cXML `Status` with error code (same as Yves) |
| `POST /punchout-gateway/oci/{connectionSlug}` | Plain controller, form | Public, OCI credentials, Storefront API connection | `302` to the frontend start URL | `401` empty body; `405` for GET |
| `POST /punchout-sessions` | API Platform resource, processor | Public | `201` `accessToken`, `refreshToken`, `tokenType`, `expiresIn`, `cartId`, `storeName`, `protocol` | `401` code `4801` (generic), `422` request validation |
| `GET /punchout-cart-transfers/{cartId}` | API Platform resource, provider | `is_granted('ROLE_CUSTOMER')` | `200` `actionUrl`, `formTarget`, `fields` | `401` invalid token, `403` missing token, `404` code `4802` (not found, no permission, or not owned), `422` code `4803` (not a PunchOut cart, or unsupported protocol) |
| `GET /carts`, `GET /carts/{cartId}` | Extension of `carts` | Existing | Read-only `isPunchout`, `punchoutProtocol` | Existing |

Resource files: `resources/api/storefront/punchout-sessions.resource.yml`, `punchout-cart-transfers.resource.yml`, `carts.resource.yml`. The `punchout-cart-transfers` resource declares its identifier property for `{cartId}`. In this spec, `{cartId}` is the cart UUID. The existing `carts` resource names its identifier and URI variable `uuid` (`GET /carts/{uuid}`). Route file in the project: `config/GlueStorefront/routes/punchout_gateway.php`.

#### Yves

- `CxmlController::setupAction()` and `OciController::indexAction()` set `isApiRequest = false` on the request transfer.
- `CxmlResponseBuilder`, `PunchoutFormDataBuilder` and the form handler plugins delegate to the new Service methods. Their interfaces do not change.

### 2.9 Test Coverage Outline

| Tested class or flow | Test type | Cases |
|---|---|---|
| `PunchoutGatewayFacade::consumePunchoutSessionToken()` | Functional | Valid token: success, `valid_to` is now. Second call: failure. Expired token: failure. Unknown token: failure. Yves connection: failure, token expired. Inactive connection: failure, token expired. Customer not found: failure, token expired. |
| `PunchoutGatewayFacade::getPunchoutSessionByToken()` | Functional | Valid token: returns protocol, store, quote UUID; session unchanged. Expired or used token: failure. Unknown token: failure. Token of a Yves connection: failure, token not changed. |
| `PunchoutGatewayFacade::startPunchoutCxmlSession()` | Functional | Token of a Storefront API connection: error. Token of an OCI session: error. Token of a Yves cXML session: success (unchanged). |
| `PunchoutGatewayFacade::processPunchoutCxmlSetupRequest()` | Functional | Storefront API connection and request: absolute `StartPage` with token. Yves connection and request: relative Yves start URL. Channel mismatch in both directions: error response. Storefront API connection without URL: error response. Token length and validity from the config. |
| `PunchoutGatewayFacade::processPunchoutOciLoginRequest()` | Functional | Session has token and `valid_to`. Token length and validity from the config. Storefront API connection: redirect URL with token. Yves connection: `getOciDefaultStartUrl()`. Channel mismatch in both directions: `ERROR_CONNECTION_NOT_FOUND`. Storefront API connection without URL: error response. |
| `PunchoutGatewayFacade::createPunchoutConnection()`, `updatePunchoutConnection()`, `findPunchoutConnectionById()` | Functional | `isApi` and `frontendStartUrl` are saved and read. A connection without the keys reads as `isApi = false`. |
| `OauthFacade::processAccessTokenRequest()` with grant `punchout_session` | Functional | Valid token: access and refresh token, customer identifier same as a password-grant token. Replay: invalid. Missing parameter: invalid. Token of a Yves connection: invalid. Covers the grant type, the user provider, the scope provider and the configuration provider plugins. |
| Second consumption of one token (atomic update) | Functional | Two consumptions of one token: exactly one success. The single conditional `UPDATE` (affected rows = 1) gives the guarantee. The test asserts that the second call gets 0 affected rows. Real parallel execution is not tested (AC6). |
| `Zed\PunchoutGatewayConfig`, `Yves\PunchoutGatewayConfig::isLoggingEnabled()` | Functional | Stored values under the `integrations:punchout:…` keys are returned for logging, token validity and token length (D16). Deprecated methods return the same values. |
| `PunchoutConnectionFormType` | Functional | "Storefront API" without URL: invalid. "Storefront API" with `http://` URL: invalid. "Storefront API" with `https://` URL: valid. "Yves" without URL: valid. OCI "Storefront API" with `GET`: saved as `POST`. |
| `PunchoutConnectionTable` | Functional | Column "Channel" shows "Yves" for a connection without the key and "Storefront API" for `isApi = true`. |
| `PunchoutGatewayService::buildPunchoutFormData()` | Functional | cXML, OCI, no session, unsupported protocol, OCI `~TARGET` form target. |
| `PunchoutGatewayService::buildCxmlSetupResponseXml()` | Functional | Success document, error document. |
| `PunchoutGatewayClient::getPunchoutSessionByToken()` | Functional | Returns the Zed response through the gateway. |
| `PunchoutRestCartAttributesMapperPlugin` | Functional (Glue) | PunchOut quote: `isPunchout=true`, protocol. Quote without session: `false`, `null`. |
| `POST /punchout-cxml-setup/{connectionSlug}` | Storefront API | Storefront API connection: `200`, `StartPage` with token. Yves connection: `401` error status. Bad secret: `401` error status. Bad XML: `401` error status. |
| `POST /punchout-gateway/oci/{connectionSlug}` | Storefront API | Storefront API connection: `302` with token. Yves connection: `401` empty. Bad credentials: `401` empty. GET: `405`. |
| `POST /punchout-sessions` | Storefront API | Valid: `201` with all attributes. Replay: `401` code `4801`. Unknown: `401` code `4801`. Missing `sessionToken`: `422`. |
| `GET /punchout-cart-transfers/{cartId}` | Storefront API | cXML cart: `cxml-urlencoded` field. OCI cart: OCI fields. Cart of another customer (also a shared cart): `404` code `4802`. Normal cart: `422` code `4803`. No token: `403`. Invalid token: `401`. |
| `GET /carts/{cartId}` | Storefront API | PunchOut cart: `isPunchout=true`, protocol. Normal cart: `false`, `null`. |
| `/carts`, `/cart-items` with the issued token | Storefront API | Token from `POST /punchout-sessions`: `GET /carts/{cartId}` and adding an item to the PunchOut cart succeed (AC7). |
| Existing Yves tests (form handler plugins, security header plugins, session writer) | Functional | All existing Yves tests pass. |
| Yves endpoints with a Storefront API connection | Functional | `processPunchoutCxmlSetupRequest()` and `processPunchoutOciLoginRequest()` with `isApiRequest = false` and a Storefront API connection: error response (covered by the Facade channel-mismatch rows). |
| `readme.md` "Headless integration" section | Review | Backend steps (FR8), frontend responsibilities (FR9), OCI POST-only rule (D11) (AC16). |
| Demo pages `public/Yves/punchout-*` | Manual | cXML and OCI flows end to end with the demo Storefront API connections (AC17). The browser `required` check of the frontend start URL field (AC12). |

CI (`.github/workflows/ci.yml`): today it runs translation parity, `composer validate`, `composer install`, `codecept build` and `cs-check`, and no tests. After the change it runs the functional suites (Zed, Service, Client, Glue, Yves) and the Storefront API suite with a database service. `codeception.yml` includes the new Client and Glue suites. The project gate `api:contract:coverage` (`spryker_api_platform.php`) also checks the new resources and the error codes `4801`–`4803`. The gate reads only `tests/<namespace>/Glue` of each module, so the Storefront API tests are in `tests/SprykerEcoTest/Glue/PunchoutGateway/`. Each documented error code needs a test, otherwise the gate fails.

### 2.10 Risks and Open Questions

#### Risks

| Risk | Impact | Mitigation |
|---|---|---|
| The session token leaks through the URL (browser history, `Referer`, logs). | High | Single use, short validity (600 s), the frontend removes `?session=` after the exchange, `Referrer-Policy: no-referrer` documented (FR9). |
| Plain routes in the Storefront API application collide with the API Platform listeners (format negotiation, error rendering, JSON:API, the `xml` format for `text/xml`). | Medium | Spike first. The spike also checks the service registration of the vendor controllers. Fallback: a separate route group that the API Platform listeners skip. |
| The Storefront API tests need a running Glue Storefront application in the module CI. The module CI runs no tests today. | Medium | Set up the database service and the application bootstrap in the CI job before the API tests. Spike together with the routing spike. |
| Code other than the processor calls the `punchout_session` grant through `OauthClient::processAccessTokenRequest()`. The Storefront API `/token` endpoint does not accept the grant. | Low | The grant accepts only a valid, unused token of an active Storefront API connection (D5). |
| The customer tokens stay valid after transfer-back. | Low | Accepted (D4). Normal OAuth TTL. The frontend discards the tokens after the form submit. |
| The customer identifier differs from password-grant tokens (company user context). | Medium | The user provider delegates to `getCustomerImpersonationOauthUser()`, so the same identifier expander chain runs. The customer source differs from the password path (`getCustomerOauthUser()`). The functional test confirms equal identifiers. |
| A project with a custom `processorPluginClass` bypasses the token generator and the start URL resolver. They run only through the processor plugins (`resolveSession()`, `expandResponse()`). The channel check in the processors is not affected. | Low | Document it in the readme for projects with custom processor plugins. |
| The grant uses the deprecated `OauthGrantTypeConfigurationProviderPluginInterface`. A future major of `oauth-extension` can remove it. | Low | Same as the reference grant `customer_impersonation`. Change both together when the stack is removed. |
| `CartsRestApiClient::findQuoteByUuid()` must return the quote with `punchoutSession`. Code check: `CartsRestApi` calls `QuoteFacade::findQuoteByUuid()`. The `Quote` `QuoteReader` runs `PunchoutSessionQuoteExpanderPlugin` (wired in the project `QuoteDependencyProvider::getQuoteExpanderPlugins()`). | Low | Confirm in the first Storefront API test of `punchout-cart-transfers`. |
| Values stored under the old configuration keys (`punchout_gateway:…`) are not read after the bugfix (D16). | Low | Release note: save the PunchOut settings again in the Back Office. |
| A manual database change removes `frontendStartUrl` from a Storefront API connection. | Low | Setup and login fail with `401` and a log entry (acceptance criterion 14). |

#### Open questions

- Q1: Do plain routes collide with the API Platform listeners in the Storefront API application? The spike answers this question (see 2.1 and 2.10).
