# PunchOut Support in Storefront API - Technical Specification

> - **Status**: Draft - Review
> - **Created**: 2026-12-10
> - **Ticket**: [CC-41700](https://spryker.atlassian.net/browse/CC-41700)
> - **PRD**: none. **Solution design**: [Punchout support in Storefront API](https://spryker.atlassian.net/wiki/spaces/CORE/pages/6524370950/Punchout+support+in+Storefront+API)
> - **Implementation**: development plan, in build order. Tasks 1, 2 and 6 can start in parallel. Task 6 needs a core release before task 7.
>   1. [x] Configuration and shared contracts: key constants (D16), session token methods (D15), Storefront API token settings (D4), YAML texts, transfer properties (2.6), Shared constants, no full token in logs. Depends on: none.
>   2. [x] Service extraction: form data builder and cXML setup response builder move from Yves to the Service, Yves delegates. Depends on: none.
>   3. [x] Connection channel, persistence and Back Office: `isApi`, `frontendStartUrl` (D2, D12, D18), form, table, view page, JS toggle, translations. Depends on: 1.
>   4. [x] Protocol flows per channel (Zed): channel checks (D13), session token generator, OCI token, start URL resolver, start URL check after a custom processor plugin, Yves `isApiRequest = false`. Depends on: 1, 3.
>   5. [x] Token exchange and `punchout_session` grant: atomic consumption (D6), context read with the Client method `getPunchoutSessionByToken()` (D14), grant without refresh token and with the PunchOut marker (D4, D19), 3 OAuth plugins (D5, D7). Depends on: 1, 4.
>   6. [x] Core extension point for the company user switch: `OauthExtension`, `Oauth`, `CompanyUserAuthRestApi`, `OauthCompanyUser` (D19). Separate PR and release. Depends on: none.
>   7. [x] PunchOut company user switch: Client expander plugin with the Client model `CompanyUserOauthRequestExpander` (no Client method), Zed provider plugin, `PunchoutIdCompanyUserGrantType` (D19). Depends on: 5, 6.
>   8. [x] Storefront API layer (Glue): resource files, processors, provider, cart attributes mapper plugin, error codes `4801`–`4803`. Depends on: 2, 4, 5.
>   9. [ ] Demo shop wiring, integration tests and CI: Pyz dependency providers, demo connections and pages, suite and module CI, group D tests, `api:contract:coverage` (D17). Depends on: 7, 8.
>   10. [ ] Packaging, documentation and release: suite `composer.json`, readme "Headless integration", `CHANGELOG.md` and release note (D16). Depends on: 1–9.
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
- **Backend developer**: the developer who integrates the PunchOut Storefront API into a project (plugins, configuration).

### 1.4 Functional Requirements

- [ ] FR1: An eProcurement system sends a cXML `PunchOutSetupRequest` to a Storefront API endpoint. The endpoint returns a cXML `PunchOutSetupResponse`. Its `StartPage` URL points to the frontend start URL of the connection.
- [ ] FR2: An eProcurement system sends an OCI login (POST form) to a Storefront API endpoint. The endpoint redirects the buyer's browser to the frontend start URL of the connection. The endpoint does not accept GET (see D11).
- [ ] FR3: Both protocols use one handoff. The frontend start URL contains a one-time `session` token. The SPA exchanges the token for a customer OAuth access token, the PunchOut cart UUID and the store name.
- [ ] FR4: The token exchange uses a dedicated OAuth grant type `punchout_session`. The grant follows the design of the `customer_impersonation` grant.
- [ ] FR5: The SPA works with the PunchOut cart through the existing Storefront cart API (`/carts`, `/cart-items`).
- [ ] FR6: The SPA gets the transfer-back form data (`actionUrl`, `formTarget`, `fields`) of a PunchOut cart from a Storefront API resource. The SPA renders the form and submits it to the eProcurement system.
- [ ] FR7: The cart resource shows if a cart is a PunchOut cart, and its protocol. The SPA uses this data to show the "Transfer cart" action.
- [ ] FR8: The module documentation describes the backend integration: plugin wiring, Storefront API routes and configuration.
- [ ] FR9: The module documentation describes the frontend integration: the PunchOut flow, the API contract, the store handling, the token storage, the end of the session when the access token expires (no refresh token, D4) and the security headers that the frontend host must set.
- [ ] FR10: Each connection has a channel: Yves or Storefront API. A connection works only through the endpoints of its channel.
- [ ] FR11: A Storefront API connection has a mandatory frontend start URL. A Yves connection does not use this URL.
- [ ] FR12: The Back Office connection list shows the channel of each connection.
- [ ] FR13: A PunchOut buyer can select another company user through `POST /company-user-access-tokens`. With a PunchOut token, the new token stays a PunchOut token: no refresh token, and it expires at the end of the PunchOut session. With a normal token, the endpoint works as before (D19).

### 1.5 Non-Functional Requirements

- Performance:
  - The token exchange is one OAuth request and one session lookup.
  - Cart calls have no extra cost, apart from the existing quote expander.
- Security:
  - The session token of a Storefront API connection expires on its first grant attempt, whatever the result. The token works one time and cannot be reused. (The existing Yves cXML start does not consume the token. This feature does not change it.) The session token validity limits its lifetime (`getStorefrontApiSessionTokenValidityInSeconds()`, default 60 s). The browser follows the redirect at once, so 60 s is enough.
  - No log entry contains a full session token. The log context has the session ID, or the first 6 characters of the token when no session is found. This also applies to the existing Yves cXML start (`PunchoutSessionStarter`, `Business/Cxml/Session/PunchoutSessionStarter.php:52-55`). `PunchoutLogger` shortens the value of the `sessionToken` context key to the first 6 characters (`Shared/PunchoutGateway/Logger/PunchoutLogger.php:165-167`).
  - `POST /punchout-sessions` reads the session token only from the request body. A token in the query string is ignored, so the token does not go to the API access log.
  - The invalidation is atomic (one conditional `UPDATE`). Two concurrent exchanges of the same token cannot both succeed.
  - The grant accepts only a valid, unconsumed PunchOut session token of an active Storefront API connection. The Storefront API `/token` endpoint accepts only the `password` and `refresh_token` grants (`AuthRestApi` `OauthToken::ALLOWED_GRANT_TYPES`). But any code can call `OauthClient::processAccessTokenRequest()` with every configured grant, so the grant protects itself (defence in depth). The grant is available only for a request with the Storefront API context (`GlueAuthenticationRequestContext.requestApplication = GLUE_STOREFRONT_API_APPLICATION`). A call without this context gets `unsupported_grant_type` (D5).
  - The transfer-backed resource returns data only for carts that the authenticated customer owns (`quote.customerReference` equals the customer reference of the token). Shared carts of other customers give `404`.
  - The OCI login accepts only POST. The OCI credentials (`USERNAME`, `PASSWORD`) never appear in a URL, so they do not go to the browser history, the server logs or the `Referer` header.
  - A request through the wrong channel gets the same response as a request for an unknown connection. The response does not show that the connection exists.
  - A company user switch with a PunchOut token does not start a new PunchOut session. The new token ends at the session end (`punchoutExpiresAt`), so a switch does not extend the PunchOut session. The new token has no refresh token and carries the PunchOut marker with the unchanged session end again. A switch after the session end is rejected (D19).
  - The PunchOut marker comes only from the claims of the validated access token. The request body cannot set it. A normal token never gets PunchOut behaviour, and a PunchOut token never gets a normal token through the company user switch (D19).
- Scalability: all flows are synchronous. The feature adds no queues, events or new tables.
- Compatibility:
  - The feature reuses the existing connection data (`request_url`, `sender_identity`, credentials, mappings) without changes.
  - Existing connections have the channel Yves and work as before.
  - The URL path templates stay the same (`/punchout-cxml-setup[/{connectionSlug}]`, `/punchout-gateway/oci/{connectionSlug}`). eProcurement systems change only the host.

### 1.6 Acceptance Criteria

1. A valid cXML `PunchOutSetupRequest` for a Storefront API connection to the Storefront API returns a `PunchOutSetupResponse`. Its `StartPage` is `{frontendStartUrl}?session={token}`, with the frontend start URL of the connection.
2. An invalid cXML request (bad credentials, bad XML) returns a cXML error status with HTTP `401`, the same as the Yves endpoint.
3. A valid OCI login (POST) for a Storefront API connection to the Storefront API returns `302` to `{frontendStartUrl}?session={token}`. An invalid OCI login returns an empty `401` response. A GET request to the OCI endpoint returns `405 Method Not Allowed`.
4. `POST /punchout-sessions` with a valid token returns `201` with `accessToken`, `tokenType`, `expiresIn`, `cartId`, `storeName` and `protocol`. The response has no refresh token (D4).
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
15. The Back Office configuration values for logging, session token validity and session token length have an effect. The token validity and the token length apply to cXML and OCI tokens. The token validity applies to Yves connections only. A Storefront API connection uses `getStorefrontApiSessionTokenValidityInSeconds()` (default 60 s).
16. The module `readme.md` has a "Headless integration" section. The section contains the backend integration steps (FR8) and the frontend responsibilities (FR9). The section states that the OCI login accepts only POST (D11).
17. The demo shop console `punchout-gateway:demo-connection:create` also creates one cXML and one OCI connection with the channel "Storefront API". Their frontend start URL is the local `http://` URL of the demo frontend page (D18).
18. `OauthClient::processAccessTokenRequest()` with the grant `punchout_session`, a valid token and the Storefront API request context returns customer tokens (FR4). Without the context, it returns `unsupported_grant_type`. The Storefront API `/token` endpoint rejects the grant `punchout_session` (D5).
19. The Yves `/punchout-cxml-start` rejects a token of a Storefront API connection and a token of an OCI session.
20. `POST /company-user-access-tokens` with a PunchOut token returns a token for the selected company user without `refreshToken`. Its `expiresIn` is the remaining time until the session end in the marker, and a second switch with this token keeps the same session end. A switch after the session end is rejected. With a normal token, the response is unchanged (access token with the global TTL and a refresh token) (D19).

## 2. Technical Specification

### 2.1 Technical Context and Hints

- **Storefront API layer.**
  - All endpoints are API Platform resources (`*.resource.yml`) in the Storefront API application (`GlueStorefront`).
  - The protocol endpoints (eProcurement system → shop) are API Platform operations with a processor that returns a Symfony `Response` (`read: false`, `deserialize: false`). They take XML or form input and return XML or a `302`. The processors call the same `PunchoutGatewayClient` methods as the Yves controllers: `processPunchoutCxmlSetupRequest()` and `processPunchoutOciStartRequest()`. These call the existing Facade methods. No new Client method is necessary for the protocol endpoints.
  - The frontend endpoints (SPA → shop) are API Platform resources with a processor or a provider.
  - The Zed changes are small: a channel flag and a frontend start URL for each connection, a session token for OCI, atomic token consumption, and a new OAuth grant with its three OAuth plugins (grant type configuration, user provider, scope provider).
  - The API Platform processors and the provider are in `src/SprykerEco/Glue/PunchoutGateway/Api/Storefront/`. `ApiDirectoryLocator` looks up API classes under `<sourceDirectory>[/*][/src/*]/Glue/*/Api/<Type>` and resource files under `<sourceDirectory>[/*[/*]]/resources/api/<type>`. For `vendor/spryker-eco`, the module matches `punchout-gateway/src/SprykerEco/Glue/PunchoutGateway/Api/Storefront` and `punchout-gateway/resources/api/storefront`.
- **Reference patterns.**
  - Grant: `Spryker\Zed\OauthCustomerConnector\Business\League\Grant\CustomerImpersonationGrantType`.
  - Grant type configuration provider: `Spryker\Zed\Oauth\Communication\Plugin\Oauth\CustomerIdentityProviderOauthRequestGrantTypeConfigurationProviderPlugin` (non-deprecated `OauthRequestGrantTypeConfigurationProviderPluginInterface`, `isApplicable()` checks the grant type and the Storefront API application).
  - Request context: `OauthApi` `TokenResourceController.php:63` sets `GlueAuthenticationRequestContextTransfer` on the OAuth request.
  - `RequestExecutor::createOauthGrantTypeConfigurationTransfer()` (`src/Spryker/Oauth/src/Spryker/Zed/Oauth/Business/Model/League/RequestExecutor.php:68-80`) uses the `OauthRequestGrantTypeConfigurationProviderPlugin` stack when the request has a context, and the deprecated stack only when the context is `null`. `GrantTypeBuilder::buildGrant()` builds the grant from `fullyQualifiedClassName` for both stacks.
  - User identifier: `OauthCustomerConnectorFacadeInterface::getCustomerImpersonationOauthUser()`. The new user provider delegates to it, so that the customer and company-user identifier expanders run the same way as for other customer tokens.
  - API Platform token resource: `agent-customer-impersonation-access-tokens.resource.yml` (`AgentAuthRestApi`).
  - Resource extension from a second module: `OrderAmendmentsRestApi/resources/api/storefront/carts.resource.yml` adds to the `carts` resource of `CartsRestApi`. `OrderAmendmentRestCartAttributesMapperPlugin` fills the attribute.
- **Existing module API (verified names).**
  - Repository: `PunchoutGatewayRepository::findValidPunchoutSessionByToken()` finds a session with `valid_to` in the future and an active connection. Only the Zed layer can call it.
  - Client: `processPunchoutCxmlSetupRequest()`, `startPunchoutCxmlSession()`, `processPunchoutOciStartRequest()`.
  - Facade: `processPunchoutCxmlSetupRequest()`, `processPunchoutOciLoginRequest()`, `startPunchoutCxmlSession()`.
  - Service: `buildCxmlPunchoutOrderMessage()`, `mapOciFormData()`, `encodeCxml()`, `buildCxmlPayload()`, `buildCxmlStatus()`.
  - The OCI method name differs between the Client (`processPunchoutOciStartRequest`) and the Facade (`processPunchoutOciLoginRequest`). The spec uses the name of each layer.
- **Storefront API routing.** The protocol endpoints are API Platform operations, so no route file is necessary. The resource YAML supports these operation keys (`Spryker\ApiPlatform\Generator\SchemaKey`):
  - `controller` (`SchemaKey::CONTROLLER`) is not usable for a custom controller class (verified at runtime, task 8). The generator writes the value as `<ShortName>::class` (`ResourceAttributeGenerator.php:637-639`). The Glue controller resolver (`Spryker\Shared\Router\Resolver\ControllerResolver::getControllerFromString()`) returns `false` for a controller string without `:` and `.`, so the request gets `404` "Unable to find the controller". The form `Class::__invoke` resolves, but the generator turns it into invalid PHP (`Class::__invoke::class`). The protocol endpoints use a processor instead.
  - `processor`, `read`, `deserialize`, `inputFormats`. Reference: `oauth-tokens.resource.yml` (`AgenticCommerce`). Its processor takes `application/x-www-form-urlencoded` and returns its own non-JSON:API `Response`.
  - `name`: two operations of the same type in one resource need a unique `name`. Without it, the generator keeps only one of them. Reference: `guest-cart-items.resource.yml` (`CartsRestApi`).
  - `config/GlueStorefront/packages/api_platform.php:59` registers the format `xml` for `application/xml` and `text/xml`.
- **Protocol endpoint rules.**
  - The protocol processors return a Symfony `Response` for success and for failure: cXML `200` or `401` with the cXML document, OCI `302` or empty `401`. They do not throw. A thrown exception on an API Platform route goes to the API Platform error handler, which returns a JSON:API error body that an eProcurement system cannot read.
  - The cXML operation declares `xml` as input format. The resource generator has no key for an output format. A runtime check (task 8) showed that the processor runs for `Accept: text/xml`, `application/xml` and `*/*`, and for the `Accept` header of a browser on the OCI operation.
  - The OCI operation declares only `Post`, so the router returns `405` for GET (D11).
  - Each operation has `openapiContext.responses` for every status it returns. The `api:contract:coverage` gate checks them.
  - API Platform needs one identifier property for each resource. The protocol resources have no entity, so the identifier property is for documentation only, as in `oauth-tokens.resource.yml`.
  - A project route with the same path overwrites the PunchOut operation. This is a project decision. The readme explains it.
- **API Platform resource discovery.** `config/GlueStorefront/packages/spryker_api_platform.php` already reads resource files from `vendor/spryker-eco`.
- **Connection configuration storage.** `spy_punchout_connection.configuration` (JSON) holds the protocol settings and the field mapping. `PunchoutConnectionMapper` writes and reads it. The new keys `isApi` and `frontendStartUrl` go into the same JSON. No migration is necessary.
- **OCI form method check.** `PunchoutOciLoginProcessor` (`Business/Oci/Processor/PunchoutOciLoginProcessor.php:81-87`) compares the stored form method with the request method. The channel check (`ConnectionChannelValidator`, `:70-79`) runs directly before this check.
- **Configuration key bug (verified at runtime).** Commit `eb8372d` moved the configuration YAML to feature `integrations`, tab `punchout`. The key constants in `Shared\PunchoutGatewayConfig` (`:128-132`) still use `punchout_gateway:general:…` and `punchout_gateway:cxml:…`. After `configuration:sync`, the settings map has only `integrations:punchout:…` keys. `getModuleConfig()` then returns the defaults (logging: the environment value `PunchoutGatewayConstants::ENABLE_LOGGING` or `false`; 600; 32) and ignores the stored values. `Zed\PunchoutGatewayConfig` and `Yves\PunchoutGatewayConfig` both read the logging key.
- **Decisions.**

| # | Topic | Decision |
|---|---|---|
| D1 | Code location | All code (Zed, Client, Service, Glue, OAuth plugins) is in `spryker-eco/punchout-gateway`. The demo shop only wires plugins, config and demo connections, and adds two standalone demo pages (`public/Yves/`). |
| D2 | Frontend start URL | One URL for each Storefront API connection, in the connection configuration JSON (`frontendStartUrl`). Mandatory when `isApi = true`, not used when `isApi = false`. Replaces the store-level `FRONTEND_START_URLS` of the solution design. |
| D3 | OCI login failure | Same as Yves: empty `401` response (`Response::HTTP_UNAUTHORIZED`), no redirect. |
| D4 | Customer tokens after transfer-back | The `punchout_session` grant issues only an access token, no refresh token. Reason: a `refresh_token` request gives new tokens with the global OAuth TTL (`Shared\OauthConfig::getAccessTokenTTL()`, `PT8H`, and `getRefreshTokenTTL()`, `P1M`), because the refresh token grant does not know the PunchOut grant. With a refresh token, the frontend could keep a PunchOut session open much longer than intended. The user provider sets the session end `punchoutExpiresAt` to now + `Zed\PunchoutGatewayConfig::getStorefrontApiCustomerTokenTtl()` (default `PT1H`). The access token expires at this session end, not after the global access token TTL. The global values apply to all customer tokens, so the module does not change them. `GrantTypeExecutor` passes the global access token TTL to `respondToAccessTokenRequest()`, and the grant ignores this argument. The grants do not read the config: they compute the TTL as `punchoutExpiresAt` minus now (`PunchoutAccessTokenTtlTrait`). Oauth creates the grants with `new`, so a project override of the config does not reach them. The user provider gets the config through the factory, so a project override applies. In `respondToAccessTokenRequest()` the grant does not call `issueRefreshToken()` and does not set a refresh token on the response type. When the access token expires, the session ends, and the buyer starts a new PunchOut session from the eProcurement system. No revocation is necessary after transfer-back: the access token expires after its short validity. `GrantTypeBuilder` creates the grant with `new` and no constructor arguments (`GrantTypeBuilder::buildGrant()`), so the grant creates `PunchoutGatewayConfig` itself to read the value. A project sets the value to the average PunchOut session length of its buyers (readme). |
| D5 | Generic OAuth token endpoint | The Storefront API `/token` endpoint accepts only `password` and `refresh_token` (`OauthToken::ALLOWED_GRANT_TYPES`). The module does not change this list. Other code can call `OauthClient::processAccessTokenRequest()` with any configured grant, so the grant protects itself in two ways. First, the grant type configuration provider plugin implements `OauthRequestGrantTypeConfigurationProviderPluginInterface`. Its `isApplicable()` returns `true` only for grant type `punchout_session` and request application `GLUE_STOREFRONT_API_APPLICATION`. A call without this context, or with the context of another application, gets `unsupported_grant_type`. Second, the grant accepts only a valid, unused token of an active Storefront API connection. |
| D6 | Session (handoff) token | Expires on the first grant attempt, whatever the result. Consumption is one conditional `UPDATE`, so concurrent exchanges give exactly one success. The consumer does not tell an unknown token from an expired or used one: in all three cases the update changes no row, and the response is the same. The log entry contains the number of changed rows and the first 6 characters of the token. After the update, the consumer reads the session with `PunchoutGatewayRepository::findPunchoutSessionByToken()`, because `valid_to` is now in the past. When the context read (D14) fails, the processor returns `401` and does not call the grant. The context read finds only sessions of an active Storefront API connection. So a token of a Yves connection or of an inactive connection is not consumed through the Storefront API. The grant also rejects these tokens. |
| D7 | Grant type | Dedicated `punchout_session` grant, modelled on `customer_impersonation`. `password` is not possible, because the PunchOut buyer has no password. `customer_impersonation` is rejected: it is an agent feature, its token carries the `customer_impersonation` scope, and it would make PunchOut depend on the agent OAuth plugins. The dedicated grant checks the handoff token itself, so the processor never handles a customer reference. |
| D8 | Security headers | Documented for the frontend host. Not implemented in the module. |
| D9 | Out of scope | cXML `operation=inspect`. Blocking checkout or cart edits for PunchOut carts. Session invalidation endpoint and scheduled token invalidation: phase 2 (section 2.11). |
| D10 | OCI entry point | API first. The eProcurement system posts the OCI login to the Storefront API. The API redirects the browser to the frontend with a one-time session token. The frontend does not receive the OCI credentials. Reasons: the API reuses `processPunchoutOciStartRequest()`; the only new business logic is the channel check and the OCI session token, which both channels share; `HOOK_URL` is checked on the server (`https://` only) as today; OCI and cXML use the same handoff and grant; the frontend needs no server part to read POST forms; the OCI login is an API Platform operation, the same as the cXML setup endpoint. Rejected alternative: frontend first, where the frontend receives the OCI login and sends the credentials to an API resource. Other platforms: Intershop changed from frontend first to API first in ICM 7.10.41.3. |
| D11 | OCI HTTP method | POST only for the Storefront API, for security. Credentials in a GET query string go to the browser history, the server logs and the `Referer` header. The operation is only `Post`. A GET request gets `405` from the router. The `readme.md` documents this rule for eProcurement system admins. Yves connections keep the `POST` / `GET` choice. |
| D12 | Channel | One flag `isApi` for each connection, for both protocols, in the connection configuration JSON (no migration, minor release). The Back Office shows it as a radio group "Yves" (default) / "Storefront API". Existing connections have no key and read as Yves. |
| D13 | Channel check | Zed checks the channel. The Storefront API processors set `isApiRequest = true` on the request transfer. The Yves controllers set `isApiRequest = false` explicitly. A missing `isApiRequest` (`null`, for example from a project caller) reads as `false` (Yves). The Yves cXML start (`startPunchoutCxmlSession()`) accepts only a cXML session of a Yves connection. A mismatch with `connection.isApi` gets the response for an unknown connection. The log entry says that the `isApi` flag does not match. |
| D14 | Session context read | The `punchout-sessions` processor reads the session context (cart UUID, store, protocol) before the grant, with the new Client method `getPunchoutSessionByToken()`. In Zed it uses the existing `PunchoutGatewayRepository::findValidPunchoutSessionByToken()`. Then the grant consumes the token. `PunchoutGatewayRepository::findPunchoutSessionByToken()` stays: the token consumer reads the session with it after the conditional `UPDATE` (D6). The session row stays after the exchange, because the quote expander and the transfer-back need it. |
| D15 | Session token settings | Protocol-neutral: `getSessionTokenValidityInSeconds()` and `getSessionTokenLength()` apply to cXML and OCI. The old `getCxml*()` methods delegate and are deprecated. In the configuration YAML the group `session` (name "cXML Session") and the setting `token_length` get protocol-neutral `name` and `description`. The keys stay, so stored values stay. `getSessionTokenLength()` is the number of characters of the token. Bugfix: today the generator creates `bin2hex(random_bytes($length))`, which has two hex characters for each configured unit (default 32 gives 64 characters, maximum 128 gives 256 characters and does not fit `session_token VARCHAR(255)`). The generator now creates a hex string with exactly `getSessionTokenLength()` characters. The YAML maximum stays 128 and the texts stay in characters ("symbols"). The token validity of a Storefront API connection does not use the Back Office value. It comes from `getStorefrontApiSessionTokenValidityInSeconds()` (default 60 s), and a project changes it in its `PunchoutGatewayConfig`. The Back Office value stays for Yves connections. |
| D16 | Configuration key bugfix | The key constants change to the keys that the YAML produces (`integrations:punchout:…`). Values that the Back Office saved after commit `eb8372d` are already under these keys and take effect after the fix. No migration of values that were stored under the old keys (`punchout_gateway:…`). The GitHub release notes of the module version (linked from `CHANGELOG.md`) tell admins to save these settings again. The BC break is accepted, and the code has no fallback. The release note and the readme also state: (1) values that the Back Office saved since version 1.1.0 take effect after the update, so admins check them; (2) the Back Office setting is the only place for the PunchOut logging, in Zed and Yves; the environment value `PunchoutGatewayConstants::ENABLE_LOGGING` (`PUNCHOUT_GATEWAY_ENABLE_LOGGING`) has no effect any more, because the YAML default applies when no value is saved. Documentation only, no code change. |
| D17 | Tests and CI | All tests are in the module, because they test the module and do not work without it. The module CI runs the Zed, Client, Service and Yves functional tests and the Glue unit tests (protocol processors, cart attributes mapper plugin). The Storefront API logic tests (processor, provider) need the generated resource classes, and the Storefront API integration tests with `#[CoversApiOperation]` need a booted Glue application. These two suites have their own `codeception.yml` in `tests/SprykerEcoTest/Glue/PunchoutGateway/StorefrontApi/`, and the suite CI runs them, as for `AgenticCommerce`. The suite CI also runs the gate `api:contract:coverage`. In addition, a manual end-to-end check uses the demo pages of the demo shop. See section 2.9. |
| D18 | Frontend start URL validation | Only the Back Office form validates the URL (`https://` only). The Facade and the entity manager do not validate it. The demo console saves its Storefront API connections through the project `PunchoutDemoConnectionCreator` (entity manager, the same path as `createPunchoutConnection()`) with the local `http://` URL of the demo frontend page. |
| D19 | Company user switch | The buyer selects another company user through the existing `POST /company-user-access-tokens`, as with the password grant. PunchOut needs no own selection endpoint. Today this path has no extension point: `CompanyUserAccessTokensStorefrontProcessor` builds the `OauthRequest` itself and sets no request context. The `idCompanyUser` grant always issues a refresh token and uses the global TTL (`IdCompanyUserGrantType.php:52`). So a PunchOut token would get a normal long-lived token. A new resource alone does not help, because the core endpoint accepts every `ROLE_USER` token. The fix is a generic extension point in core (section 2.2): (1) `OauthClient::processAccessTokenRequest()` runs a new generic plugin stack `OauthRequestExpanderPluginInterface` (`OauthExtension`, Client layer) before the Zed request, for every grant type. A Client plugin cannot read the HTTP request. So `CompanyUserAuthRestApi` copies the claims of the current token into the new property `OauthRequest.identityClaims`. The claims go to Zed with the request, and the grants ignore them. (2) An expander plugin can set `GlueAuthenticationRequestContext` (`GLUE_STOREFRONT_API_APPLICATION`), so Oauth resolves the grant through `OauthRequestGrantTypeConfigurationProviderPluginInterface`. The core processor does not set the context. With the context, Oauth reads only `getOauthRequestGrantTypeConfigurationProviderPlugins()`, and projects wire `idCompanyUser` only in the old stack today. So a context set by the core processor would break the company user switch of every project that does not wire a new plugin (BC break in a minor release). (3) `OauthCompanyUser` gets a provider plugin of this stack for `idCompanyUser`, for other plugins that set the context. The PunchOut module then: (a) adds `punchoutExpiresAt` (claim `punchout_expires_at`) to the customer identifier of the `punchout_session` token. This value is the PunchOut marker: a token without it is not a PunchOut token. The marker contains no session ID, because the JWT payload is readable and an auto-increment ID shows the number of PunchOut sessions. No code reads the session through the marker. The Storefront API gets the decoded identifier as the claims (`IdentityRequestSubscriber.php:113-122`). (b) A Client expander plugin calls its Client model through the factory. For the grant type `idCompanyUser` with the marker in `OauthRequest.identityClaims`, the plugin copies `punchoutExpiresAt` into the `OauthRequest` and sets the request context (`GLUE_STOREFRONT_API_APPLICATION`). It does nothing for other grant types and for a token without the marker, so a normal token keeps the old grant resolution. `GrantTypeExecutor` passes all transfer properties to the grant as request parameters. (c) A Zed provider plugin is applicable only for `idCompanyUser` with `punchoutExpiresAt`, and the project wires it before the core plugin. Its grant `PunchoutIdCompanyUserGrantType` extends `IdCompanyUserGrantType`. It issues no refresh token, issues the access token with the remaining time until `punchoutExpiresAt` (D4), rejects the request when `punchoutExpiresAt` is reached, and adds `punchoutExpiresAt` to the new identifier. Thus a switched token stays a PunchOut token, also for the next switch. `punchoutExpiresAt` is the end of the first token, and the marker keeps it unchanged. So a switch is possible only until this end, and every switched token ends at this end. A switch never extends the PunchOut session. No new configuration is necessary. The legacy Glue REST resource (`CompanyUserAccessTokenReader`) also runs the stack through `OauthClient`, but it sets no `identityClaims`: its `RestRequest` has no claims of the token (decision of task 6). So the PunchOut plugin does nothing there. See the risk in section 2.10. |
| D20 | Protocol detection of the transfer-back form data | Each caller detects the protocol one time, and the Service has one method for each protocol: `mapCxmlFormData()` and `mapOciFormData()`. A generic Service method with a protocol check is not allowed, because Yves already detects the protocol with its form handler plugins and would check it again. Yves keeps `PunchoutFormHandlerPluginInterface`. Glue gets its own form handler plugin stack with the same contract (`isApplicable()`, `handle()`): the provider `PunchoutCartTransfersStorefrontProvider` gets it through `#[Plugins(dependencyProviderMethod: 'getPunchoutFormHandlerPlugins')]` from `Glue\PunchoutGatewayDependencyProvider`, as `CartItemsStorefrontProcessor` of `CartsRestApi` does. The first applicable plugin builds the form data. A project changes the Glue form data in its own `PunchoutGatewayDependencyProvider`, as in Yves. No applicable plugin, or `null` from the plugin: `422` code `4803`. |

### 2.2 Module Scope

- New modules: none.
- New layer in an existing module: `Glue/PunchoutGateway` in `spryker-eco/punchout-gateway` (API Platform processors and provider, cart attributes mapper plugin).
- Existing modules to change:
  - `spryker/oauth-extension` (minor release, D19): new Client plugin interface `OauthRequestExpanderPluginInterface`.
  - `spryker/oauth` (minor release, D19): `OauthClient::processAccessTokenRequest()` runs the stack `OauthDependencyProvider::getOauthRequestExpanderPlugins()` (Client) before the Zed request. New transfer property `OauthRequest.identityClaims`. Without plugins, the behaviour is unchanged.
  - `spryker/company-user-auth-rest-api` (minor release, D19): `CompanyUserAccessTokensStorefrontProcessor` sets `OauthRequest.identityClaims` from the claims of the current token (`IdentityRequestSubscriber::ATTRIBUTE_OAUTH_IDENTITY_CLAIMS`). The processor does not set `GlueAuthenticationRequestContext`: an expander plugin sets it when necessary. The legacy `CompanyUserAccessTokenReader` does not change.
  - `spryker/oauth-company-user` (minor release, D19): new `IdCompanyUserOauthRequestGrantTypeConfigurationProviderPlugin` (`OauthRequestGrantTypeConfigurationProviderPluginInterface`, applicable for grant type `idCompanyUser` and the request application `GLUE_STOREFRONT_API_APPLICATION`), for expander plugins that set the request context. The existing `IdCompanyUserOauthGrantTypeConfigurationProviderPlugin` stays for callers without the context.
  - `spryker-eco/punchout-gateway` (minor release):
    - `Shared`: transfer additions; configuration key constants fixed (D16); new configuration JSON keys `isApi`, `frontendStartUrl`; grant type constant.
    - `Service`: transfer-back form data builder and cXML setup response builder, moved from Yves.
    - `Client`: `getPunchoutSessionByToken()`.
    - `Zed/Business`: channel check (`ConnectionChannelValidator`), start URL resolver (`StartUrlResolver`), start URL check (`StartUrlValidator`), shared session token generator (`SessionTokenGenerator`), token consumer (`PunchoutSessionTokenConsumer`), OCI token issuance, OAuth grant type `PunchoutSessionGrantType`.
    - `Zed/Persistence`: atomic token consumption; `PunchoutConnectionMapper` maps `isApi` and `frontendStartUrl`.
    - `Zed/Communication`: connection form (radio group, frontend start URL field and validation, OCI method), connection table (column "Channel"), view page, new gateway action, 3 OAuth plugins.
    - `Zed` dependency provider: `OauthCustomerConnectorFacade` (new). The Customer facade is already provided.
    - Company user switch (D19): `punchoutExpiresAt` in the identifier of the `punchout_session` token, Client `PunchoutCompanyUserOauthRequestExpanderPlugin`, Zed `PunchoutIdCompanyUserOauthRequestGrantTypeConfigurationProviderPlugin` and `PunchoutIdCompanyUserGrantType`, transfer properties `OauthRequest.punchoutExpiresAt` and `OauthRequest.identityClaims`.
    - `Zed` config: protocol-neutral session token methods (D15), customer token validity `getStorefrontApiCustomerTokenTtl()` (D4).
    - `assets/Zed/js/modules/main.js`: new channel toggle (show the frontend start URL field and make it mandatory for "Storefront API"; hide the OCI GET choice). `create.js` and `edit.js` call it, as they call `initProtocolTypeToggle()` today.
    - `data/translation/Zed/en_US.csv`, `de_DE.csv`: new Back Office labels and validation messages.
    - `resources/configuration/punchout_gateway.configuration.yml`: protocol-neutral group name and descriptions (keys unchanged).
    - `resources/api/storefront`: `punchout-cxml-setups.resource.yml`, `punchout-oci-logins.resource.yml`, `punchout-sessions.resource.yml`, `punchout-cart-transfers.resource.yml`, `carts.resource.yml` (extension).
    - `readme.md`: new section "Headless integration" (FR8, FR9, D11). The section also describes the company user switch with a PunchOut token (D19), the order of the provider plugins. It also explains the start URL check after a custom processor plugin (`ERROR_START_URL_INVALID`), and that the Back Office setting is the only place for the PunchOut logging (D16). The section also states that a project route with the same path overwrites a PunchOut operation, and that a project sets the customer token validity (`getStorefrontApiCustomerTokenTtl()`) to the average PunchOut session length of its buyers (D4). For the frontend, the section states that `POST /punchout-sessions` returns no refresh token. When the access token expires (`expiresIn`), the PunchOut session ends, and the frontend tells the buyer to start a new PunchOut session from the eProcurement system (D4).
    - `Yves`: the controllers set `isApiRequest = false`. `PunchoutFormDataBuilder` still runs the form handler plugins. The plugins call the new Service method `mapCxmlFormData()` or the existing `mapOciFormData()` directly. The proxy classes `CxmlFormFieldBuilder` and `OciFormFieldBuilder` are removed. `CxmlController` calls the moved Service code `buildCxmlSetupResponseXml()` directly. The proxy class `CxmlResponseBuilder` is removed. No behaviour change.
    - `Glue`: the form handler plugin stack `PunchoutGatewayDependencyProvider::getPunchoutFormHandlerPlugins()` (D20).
    - `composer.json`: `spryker-shop/customer-page` stays in `require`, because `Yves\...\Model\LoginModel` imports its classes. `spryker-shop/cart-page` (no PHP import, listed in `dependency.json` as "Adds a widget to the cart page") moves to `suggest`, and `dependency.json` removes it from `include` (an `include` entry declares a required dependency; only `suggest` marks it optional). The release note and the readme widget step tell Yves projects to require `spryker-shop/cart-page` themselves. New `require` entries: `spryker/oauth-company-user` `^2.6.0` (base grant of `PunchoutIdCompanyUserGrantType`; minimum version of D19, because the module tests use its new provider plugin), `spryker/oauth` `^2.22.0` and `spryker/oauth-extension` `^1.13.0` (minimum versions of D19), `spryker/carts-rest-api` `^5.25.0` (first version with the API Platform `carts` resource that `carts.resource.yml` extends), `spryker/carts-rest-api-extension` `^1.7.0`, `psr/http-message`. `spryker/company-user-auth-rest-api` `<2.4.0` is a `conflict` constraint (minimum version of D19), because the module does not call its classes. `spryker/api-platform` `^1.53.0` (first version with `inputFormats`) is in `require-dev` and `suggest`, as in the core modules with API Platform resources (`CompanyUserAuthRestApi`, `OrderAmendmentsRestApi`): only API Platform loads the classes in `Glue/PunchoutGateway/Api`. `spryker/customer`, `spryker/quote`, `spryker/oauth-customer-connector` and `league/oauth2-server` are already required. New `require-dev` entries for the tests: `spryker/company`, `spryker/company-user`, `spryker/monolog`, `spryker/twig`. The suite `composer.json` is task 10.
    - `codeception.yml`, `.github/workflows/ci.yml`: Client and Glue suites, Glue unit tests, test run with a database service (D17).
- Spryker modules that the module uses: `oauth` and `oauth-extension` (changed by task 6, see above). No change: `oauth-customer-connector`, `api-platform`, `carts-rest-api`, `carts-rest-api-extension`, `quote`, `customer`. `glue-storefront-api-application` is the runtime application of the API Platform resources. The module calls no class of it directly.
- Demo shop (`spryker/suite`), wiring only:
  - `src/Pyz/Oauth/src/Pyz/Zed/Oauth/OauthDependencyProvider.php`: grant type configuration provider plugin in `getOauthRequestGrantTypeConfigurationProviderPlugins()`, user provider and scope provider plugins. In the same stack, `PunchoutIdCompanyUserOauthRequestGrantTypeConfigurationProviderPlugin` before `IdCompanyUserOauthRequestGrantTypeConfigurationProviderPlugin` (D19).
  - `src/Pyz/Oauth/src/Pyz/Client/Oauth/OauthDependencyProvider.php`: `PunchoutCompanyUserOauthRequestExpanderPlugin` in `getOauthRequestExpanderPlugins()` (D19).
  - `src/Pyz/CartsRestApi/src/Pyz/Glue/CartsRestApi/CartsRestApiDependencyProvider.php`: `PunchoutRestCartAttributesMapperPlugin`.
  - `src/Pyz/PunchoutGateway/src/Pyz/Zed/PunchoutGateway/Communication/Console/PunchoutDemoConnectionCreateConsole.php` and `Business/DemoConnection/PunchoutDemoConnectionCreator.php`: two more demo connections (cXML and OCI) with the channel "Storefront API" and the local `http://` URL of the demo frontend page (D18). They need a new `sender_identity` and a new OCI `request_url` (for example `/punchout-gateway/oci/demo-api`), because of the unique constraints. The existing demo connections use `MyNewIdentity` and `/punchout-gateway/oci/demo`.
  - `public/Yves/`: two standalone demo pages, one for the eProcurement system simulator and one for the headless frontend.
  - `.github/workflows/ci.yml`, job step "Run API Platform project test suites" (D17, section 2.9):
    - The `for` loop also reads `vendor/spryker-eco/*/tests/SprykerEcoTest/Glue/*/*/codeception.yml`. Today it reads only `tests/PyzTest/Glue/*/codeception.yml`, `src/SprykerFeature/*/tests/SprykerFeatureTest/Glue/*/codeception.yml` and `src/SprykerFeature/*/tests/SprykerFeatureTest/Glue/*/*/codeception.yml`.
    - The `sed` that gets the module name also matches `vendor/spryker-eco/<module>/`. Today it matches only `tests/PyzTest/Glue` and `src/SprykerFeature`. Without this change, the module name is the full configuration path, and the report file name `report-api-platform-$module-$suite.xml` contains `/`.

### 2.3 Technical Constraints

- Yves is not deployed. No Yves session, widget or security firewall is available.
- The Storefront API application uses API Platform. JSON:API is the default format. The XML and form-urlencoded protocol endpoints do not fit API Platform resources.
- The frontend host sets the response security headers (CSP `form-action`, `frame-ancestors`, `Referrer-Policy`). The module documents them and does not implement them.
- No database migration. Token consumption reuses `spy_punchout_session.valid_to`. The channel and the frontend start URL are keys in `spy_punchout_connection.configuration`.
- The public API change is additive. Existing connections have the channel Yves, and the module behaves as today for them. Bugfix: the values of three configuration key constants are fixed (D16); see the release note. Packaging: `spryker-shop/cart-page` moves to `suggest`. The release type of the module is minor.
- PHP `>=8.3`.
- **Constructor argument order (module convention).** Model constructors in all layers declare their arguments in this order:
  1. Facades, services and clients.
  2. Local models of the module (validators, resolvers, mappers, `PunchoutLoggerInterface`).
  3. Plugin stacks.
  4. Repository and entity manager.
  5. Config.

  Scalar arguments are not allowed. Exceptions: classes that extend `AbstractTable` (`PunchoutConnectionTable`, `PunchoutCredentialTable`) and `CustomerChoiceLoader` (for now). The constructors of 15 existing classes and their factory and test calls were reordered to follow this order. In `LoginModel`, the Symfony `TokenStorageInterface` counts as a local model.

### 2.4 Module Dependency Graph

```mermaid
flowchart TB
    PG["PunchoutGateway<br/>(spryker-eco, UPDATED, minor)"]
    OAUTH["Oauth<br/>(UPDATED, minor)"]
    OEXT["OauthExtension<br/>(UPDATED, minor)"]
    OCC["OauthCustomerConnector"]
    CUST["Customer"]
    QUOTE["Quote"]
    CRA["CartsRestApi"]
    CRAE["CartsRestApiExtension"]
    API["ApiPlatform"]
    CUA["CompanyUserAuthRestApi<br/>(UPDATED, minor)"]
    OCU["OauthCompanyUser<br/>(UPDATED, minor)"]
    PYZ["Suite project wiring<br/>(no release)"]

    PG -.->|"Provides:<br/>PunchoutSessionOauthRequestGrantTypeConfigurationProviderPlugin<br/>PunchoutSessionOauthUserProviderPlugin<br/>PunchoutSessionOauthScopeProviderPlugin"| OAUTH
    PG -->|"Implements:<br/>OauthRequestGrantTypeConfigurationProviderPluginInterface<br/>OauthUserProviderPluginInterface<br/>OauthScopeProviderPluginInterface"| OEXT
    PG -.->|"Uses:<br/>OauthClient::processAccessTokenRequest()<br/>Zed GrantTypeInterface, UserRepositoryInterface"| OAUTH
    PG -.->|"Uses:<br/>OauthCustomerConnectorFacade::getCustomerImpersonationOauthUser()<br/>OauthCustomerConnectorFacade::getScopes()"| OCC
    PG -.->|"Uses:<br/>CustomerFacade::getCustomerByCriteria()"| CUST
    PG -.->|"Provides (existing):<br/>PunchoutSessionQuoteExpanderPlugin"| QUOTE
    PG -.->|"Uses:<br/>CartsRestApiClient::findQuoteByUuid()"| CRA
    PG -.->|"Provides:<br/>PunchoutRestCartAttributesMapperPlugin"| CRA
    PG -->|"Implements:<br/>RestCartAttributesMapperPluginInterface"| CRAE
    PG -.->|"Uses:<br/>State\Processor\AbstractStorefrontProcessor<br/>State\Provider\AbstractStorefrontProvider"| API
    PG -.->|"Provides (Client):<br/>PunchoutCompanyUserOauthRequestExpanderPlugin"| OAUTH
    PG -->|"Implements:<br/>OauthRequestExpanderPluginInterface"| OEXT
    OAUTH -->|"Runs the stack of (Client):<br/>OauthRequestExpanderPluginInterface"| OEXT
    CUA -.->|"Uses:<br/>OauthClient::processAccessTokenRequest()<br/>with OauthRequest.identityClaims"| OAUTH
    PG -.->|"Extends:<br/>IdCompanyUserGrantType"| OCU
    PG -.->|"Provides:<br/>PunchoutIdCompanyUserOauthRequestGrantTypeConfigurationProviderPlugin"| OAUTH
    OCU -.->|"Provides (new):<br/>IdCompanyUserOauthRequestGrantTypeConfigurationProviderPlugin"| OAUTH
    PYZ -.->|"Uses:<br/>PunchoutGateway plugins, demo connections"| PG

    style PG fill:lightblue,stroke:#000,color:#000
    style OAUTH fill:lightyellow,stroke:#000,color:#000
    style OEXT fill:lightyellow,stroke:#000,color:#000
    style OCC fill:white,stroke:#000,color:#000
    style CUST fill:white,stroke:#000,color:#000
    style QUOTE fill:white,stroke:#000,color:#000
    style CRA fill:white,stroke:#000,color:#000
    style CRAE fill:white,stroke:#000,color:#000
    style API fill:white,stroke:#000,color:#000
    style CUA fill:lightyellow,stroke:#000,color:#000
    style OCU fill:lightyellow,stroke:#000,color:#000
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
        +string punchoutExpiresAt
        +array identityClaims
        +GlueAuthenticationRequestContext glueAuthenticationRequestContext
    }
    class GlueAuthenticationRequestContext {
        +string requestApplication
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
  - `PunchoutCxmlSetupRequest.isApiRequest`, `PunchoutOciLoginRequest.isApiRequest`: the channel of the request (D13). The Storefront API processors set `true`, the Yves controllers set `false`.
  - `PunchoutSessionStartResponse.punchoutSession`: the session of the read or consumed token. The Storefront API reads `punchoutSession.connection.protocolType`, `storeName` and `quote.uuid` from the response.
  - `OauthRequest.punchoutSessionToken`, `OauthUser.punchoutSessionToken`: the grant parameter `punchout_session_token`. The processor sets `OauthRequest.punchoutSessionToken` from the `sessionToken` attribute. `GrantTypeExecutor` sends `OauthRequest::toArray()` (snake_case keys) as the parsed body. The OAuth user repository fills `OauthUser` from it with `fromArray()`. The module declares the property on both transfers in its own transfer XML.
  - `OauthRequest.glueAuthenticationRequestContext`, `GlueAuthenticationRequestContext.requestApplication`: the request context of the grant (D5). The processor sets `requestApplication = GLUE_STOREFRONT_API_APPLICATION`. The module declares both properties in its own transfer XML, with the type of the owning declaration in `oauth`.
  - `OauthRequest.punchoutExpiresAt`: the PunchOut marker and the end of the PunchOut session for the company user switch (D19). `PunchoutCompanyUserOauthRequestExpanderPlugin` sets it from `OauthRequest.identityClaims`. `GrantTypeExecutor` sends it as the request parameter `punchout_expires_at`. The `punchout_session` user provider and `PunchoutIdCompanyUserGrantType` write the same value (`punchout_expires_at`) into the user identifier JSON of the token.
  - `OauthRequest.identityClaims`: the claims of the current token (the decoded user identifier). `CompanyUserAuthRestApi` sets it, and `PunchoutCompanyUserOauthRequestExpanderPlugin` reads it through the Client model `CompanyUserOauthRequestExpander` (D19). The module declares it in its own transfer XML, with the type of the owning declaration in `oauth` (`array`, singular `identityClaims`).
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
| Service | `PunchoutGatewayService::mapCxmlFormData()` (model `Mapper\CxmlFormDataMapper`), `buildCxmlSetupResponseXml()` (logic moved from Yves) | New |
| Client | `PunchoutGatewayClient::getPunchoutSessionByToken()` | New |
| Client | `Plugin\Oauth\PunchoutCompanyUserOauthRequestExpanderPlugin` (D19) | New |
| Zed Business | `Channel\ConnectionChannelValidator`, `StartUrl\StartUrlResolver`, `StartUrl\StartUrlValidator`, `Session\SessionTokenGenerator`, `Session\PunchoutSessionTokenConsumer` | New |
| Zed Business | `PunchoutGatewayFacade`: `getPunchoutSessionByToken()` | New |
| Zed Business | `PunchoutCxmlSetupRequestProcessor` (channel check after the connection lookup, same `ERROR_CONNECTION_NOT_FOUND` response), `CxmlPunchoutResponseExpander` (start URL resolver), `CxmlPunchoutSessionResolver` and `OciPunchoutSessionResolver` (token generator), `PunchoutOciLoginProcessor` (channel check next to the method check, start URL resolver), `PunchoutSessionStarter` (Yves cXML start: accepts only a cXML session of a Yves connection) | Changed |
| Zed Business | `League\Grant\PunchoutSessionGrantType` | New |
| Zed Business | `League\Grant\PunchoutIdCompanyUserGrantType` (extends `IdCompanyUserGrantType`, D19), `League\Grant\PunchoutAccessTokenTtlTrait` (TTL until `punchoutExpiresAt`, used by both grants) | New |
| Zed Persistence | Entity manager: atomic token consumption. `PunchoutConnectionMapper`: `isApi`, `frontendStartUrl` | Changed |
| Zed Communication | `GatewayController::getPunchoutSessionByTokenAction()`, 3 OAuth plugins, `PunchoutIdCompanyUserOauthRequestGrantTypeConfigurationProviderPlugin` (D19) | New |
| Zed Communication | `PunchoutConnectionFormType` (radio group, URL field, validation), `PunchoutOciConfigurationFormType` (method for Storefront API), `PunchoutConnectionTable` (column "Channel"), view page | Changed |
| Zed config | `getSessionTokenValidityInSeconds()`, `getSessionTokenLength()`, `getStorefrontApiSessionTokenValidityInSeconds()`, `getStorefrontApiCustomerTokenTtl()`; `getCxml*()` deprecated | Changed |
| Zed DependencyProvider | `OauthCustomerConnectorFacade` | Changed |
| Glue | `PunchoutGatewayFactory` (mapper of the cart attributes plugin, `PunchoutGatewayService` for the form handler plugins), `PunchoutGatewayConfig` (error codes `4801`–`4803`), `PunchoutGatewayDependencyProvider` (form handler plugin stack, D20). API Platform injects the Client, Service, `OauthClient` and `CartsRestApiClient` into the processors and the provider through the constructor | New |
| Glue | `Api\Storefront\Processor\PunchoutCxmlSetupsStorefrontProcessor`, `Api\Storefront\Processor\PunchoutOciLoginsStorefrontProcessor` (protocol endpoints, return a `Response`) | New |
| Glue | `Api\Storefront\Processor\PunchoutSessionsStorefrontProcessor`, `Api\Storefront\Provider\PunchoutCartTransfersStorefrontProvider` | New |
| Glue | `Plugin\CartsRestApi\PunchoutRestCartAttributesMapperPlugin` | New |
| Glue | `Dependency\Plugin\PunchoutFormHandlerPluginInterface`, `Plugin\PunchoutGateway\DefaultCxmlPunchoutFormHandlerPlugin`, `Plugin\PunchoutGateway\DefaultOciPunchoutFormHandlerPlugin` (D20) | New |
| resources | `resources/api/storefront/punchout-cxml-setups.resource.yml`, `punchout-oci-logins.resource.yml`, `punchout-sessions.resource.yml`, `punchout-cart-transfers.resource.yml`, `carts.resource.yml` (extension); configuration YAML texts and token length maximum | New / changed |
| assets, data, packaging, docs | `assets/Zed/js/modules/main.js`, `create.js`, `edit.js`, translation CSVs, `readme.md`, `composer.json`, `dependency.json`, `codeception.yml`, `.github/workflows/ci.yml` | Changed |
| Yves | `CxmlController`, `OciController`: set `isApiRequest = false`. `PunchoutFormDataBuilder` still runs the form handler plugins. The plugins call `PunchoutGatewayService::mapCxmlFormData()` or `mapOciFormData()` directly. `CxmlFormFieldBuilder`, `OciFormFieldBuilder` and their interfaces are removed. `CxmlController` calls `PunchoutGatewayService::buildCxmlSetupResponseXml()` directly. `CxmlResponseBuilder` and its interface are removed | Changed |

#### 2.7.1 cXML setup

```mermaid
sequenceDiagram
    actor P as eProcurement system (external)
    participant AP as API Platform (punchout-cxml-setups operation)
    participant C as PunchoutCxmlSetupsStorefrontProcessor
    participant PC as PunchoutGatewayClient
    participant ZG as Zed Gateway
    participant PF as PunchoutGatewayFacade
    participant PS as PunchoutGatewayService
    participant DB as Database

    P->>AP: POST /punchout-cxml-setup/{connectionSlug} (cXML PunchOutSetupRequest, text/xml)
    AP->>C: process() (read: false, deserialize: false)
    C->>PC: processPunchoutCxmlSetupRequest() (isApiRequest = true)
    PC->>ZG: ZedRequestClient: /punchout-gateway/gateway/process-punchout-cxml-setup-request
    ZG->>PF: processPunchoutCxmlSetupRequest()
    PF->>DB: read connection, check secret and channel, write quote and session (token, valid_to)
    PF-->>C: PunchoutSetupResponse (startPageUrl = connection frontendStartUrl with session token)
    C->>PS: buildCxmlSetupResponseXml()
    C-->>P: 200 cXML PunchOutSetupResponse (StartPage), or 401 cXML error status (Response object, no exception)
```

A channel mismatch or a missing `frontendStartUrl` gives the same error status as an unknown sender identity. The log entry gives the reason. The error document has the cXML `Status@code` `500`, and the HTTP status is `401` (as in Yves). The Storefront API processor does not add a base URL to `startPageUrl`, because the frontend start URL is already absolute. (The Yves controller adds the Yves base URL to its relative start URL.)

#### 2.7.2 OCI login

```mermaid
sequenceDiagram
    actor B as Buyer browser
    participant AP as API Platform (punchout-oci-logins operation)
    participant C as PunchoutOciLoginsStorefrontProcessor
    participant PC as PunchoutGatewayClient
    participant ZG as Zed Gateway
    participant PF as PunchoutGatewayFacade
    participant DB as Database

    B->>AP: POST /punchout-gateway/oci/{connectionSlug} (USERNAME, PASSWORD, HOOK_URL, form)
    AP->>C: process() (read: false, deserialize: false)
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

The operation is only `Post` (D11). A GET request gets `405` from the router. The processor returns the `302` and the empty `401` as `Response` objects and does not throw.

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
    UP->>DB: PunchoutSessionTokenConsumer (Business model through the factory): expire token (1 conditional update), read session and customer
    UP->>OCC: getCustomerImpersonationOauthUser()
    OCC-->>UP: OauthUser (userIdentifier)
    OF-->>R: OauthResponse (access token, no refresh token)
    R-->>S: 201 {accessToken, tokenType, expiresIn, cartId, storeName, protocol}
```

The processor reads the context first, because the OAuth response carries only tokens (D14). The token expires in the first step of `PunchoutSessionTokenConsumer::consumeSessionToken()`, whatever the result of the later steps (D6). A failed context read or a failed grant (`OauthResponse.isValid = false`) gives `401` with one generic error (`4801`). A missing `sessionToken` gives `422`. The processor throws the API exception with code `4801` itself, because the public resource has no `securityCode`. The processor sets `OauthRequest.glueAuthenticationRequestContext` with `requestApplication = GLUE_STOREFRONT_API_APPLICATION`. With this context, `RequestExecutor` resolves the grant through the `OauthRequestGrantTypeConfigurationProviderPlugin` stack (D5).

#### 2.7.4 Cart transfer-back

```mermaid
sequenceDiagram
    actor S as Headless frontend
    participant R as PunchoutCartTransfersStorefrontProvider
    participant CC as CartsRestApiClient
    participant ZG as Zed Gateway
    participant DB as Database
    participant FH as Glue form handler plugins
    participant PS as PunchoutGatewayService
    actor P as eProcurement system (external)

    S->>R: GET /punchout-cart-transfers/{cartId} (Bearer)
    R->>CC: findQuoteByUuid() (uuid, customerReference, customer)
    CC->>ZG: ZedRequestClient: /carts-rest-api/gateway/find-quote-by-uuid
    ZG->>DB: QuoteFacade::findQuoteByUuid(), Quote QuoteReader runs PunchoutSessionQuoteExpanderPlugin
    CC-->>R: QuoteResponse (quote with punchoutSession)
    R->>R: check quote.customerReference = token customer (else 404 4802)
    R->>FH: isApplicable() of each plugin, first applicable plugin: handle()
    FH->>PS: mapCxmlFormData() or mapOciFormData()
    R-->>S: 200 {actionUrl, formTarget, fields}
    S->>P: browser form POST to actionUrl (cXML PunchOutOrderMessage or OCI fields)
```

No quote, no read permission, or a quote that another customer owns (`quote.customerReference` differs from the token customer; this includes shared carts) gives `404`. A quote without a PunchOut session or with an unsupported protocol gives `422`: no form handler plugin is applicable, or the applicable plugin returns `null`.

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

#### 2.7.7 Company user switch with a PunchOut token

```mermaid
sequenceDiagram
    actor S as Headless frontend
    participant IS as ApiPlatform IdentityRequestSubscriber
    participant R as CompanyUserAccessTokensStorefrontProcessor
    participant OC as OauthClient
    participant EP as PunchoutCompanyUserOauthRequestExpanderPlugin
    participant OF as OauthFacade
    participant CP as PunchoutIdCompanyUserOauthRequestGrantTypeConfigurationProviderPlugin
    participant G as PunchoutIdCompanyUserGrantType

    S->>IS: POST /company-user-access-tokens {idCompanyUser} (Bearer PunchOut token)
    IS->>IS: validate token, claims = decoded user identifier (punchoutExpiresAt)
    IS->>R: process()
    R->>OC: processAccessTokenRequest() (grantType idCompanyUser, identityClaims)
    OC->>EP: expand(OauthRequest)
    EP->>EP: CompanyUserOauthRequestExpander::expand() (Client model through the factory)
    EP-->>OC: OauthRequest with punchoutExpiresAt, Storefront API context
    OC->>OF: processAccessTokenRequest() (Zed request)
    OF->>CP: isApplicable() (idCompanyUser and punchoutExpiresAt set)
    CP-->>OF: true, PunchoutIdCompanyUserGrantType
    OF->>G: respondToAccessTokenRequest()
    G->>G: reject when punchoutExpiresAt is reached
    G->>G: validate company user of the customer (parent)
    G->>G: access token with TTL punchoutExpiresAt minus now, identifier with punchoutExpiresAt, no refresh token
    G-->>R: OauthResponse (access token, no refresh token)
    R-->>S: 201 {accessToken, tokenType, expiresIn}
```

With a normal token, the claims have no marker. With another grant type, the plugin is not applicable. In both cases, the expander plugin does not change the `OauthRequest` and does not set the request context. So Oauth resolves the grant through the old stack (`IdCompanyUserOauthGrantTypeConfigurationProviderPlugin`), which selects `IdCompanyUserGrantType`. The response is unchanged (D19).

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
| `Shared\PunchoutGatewayConfig` | `ERROR_CONNECTION_CHANNEL_MISMATCH`, `ERROR_FRONTEND_START_URL_MISSING`, `ERROR_START_URL_INVALID` | Log messages: the `isApi` flag of the connection does not match the request. The Storefront API connection has no frontend start URL. After a custom processor plugin, the start URL does not point to the frontend start URL, or the session has no token. |
| `Zed\PunchoutGatewayConfig` | `getSessionTokenValidityInSeconds(): int` | Validity of the session token for cXML and OCI of a Yves connection. Reads the existing key. Default 600. |
| `Zed\PunchoutGatewayConfig` | `getStorefrontApiSessionTokenValidityInSeconds(): int` | Validity of the session token for cXML and OCI of a Storefront API connection. Not a Back Office setting. Default 60. |
| `Zed\PunchoutGatewayConfig` | `getStorefrontApiCustomerTokenTtl(): string` | Validity of the PunchOut session that the `punchout_session` grant starts, as an ISO 8601 interval for `DateInterval`. `PunchoutSessionOauthUserProvider` sets `punchoutExpiresAt` to now + this value. The access tokens of the grant and of the PunchOut company user switch (D19) end at `punchoutExpiresAt` (the grants issue no refresh token). Not a Back Office setting. Default `PT1H`. A project sets it to the average PunchOut session length of its buyers (D4). |
| `Zed\PunchoutGatewayConfig` | `getSessionTokenLength(): int` | Number of characters of the session token for cXML and OCI. Reads the existing key. Default 32. |
| `Zed\PunchoutGatewayConfig` | `getCxmlSessionStartUrlValidityInSeconds()`, `getCxmlSessionTokenLength()` | `@deprecated`. Delegate to the new methods. |
| `resources/configuration/punchout_gateway.configuration.yml` | groups `logging`, `session` | Group `session`: `name` "PunchOut Session" (today "cXML Session"), protocol-neutral descriptions. `token_length`: maximum 128 characters, unchanged (D15). Keys unchanged. |

#### Zed Facade `PunchoutGatewayFacadeInterface`

```php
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
  - The log entry for an unknown or expired token contains the first 6 characters of the token, not the full token.
- `processPunchoutCxmlSetupRequest()`:
  - Returns the error response for an unknown sender identity when `connection.isApi` differs from `PunchoutCxmlSetupRequest.isApiRequest`. Logs `ERROR_CONNECTION_CHANNEL_MISMATCH`.
  - For a Storefront API connection, `startPageUrl` is `{connection.frontendStartUrl}?session={token}`. Returns an error response and logs `ERROR_FRONTEND_START_URL_MISSING` when the URL is empty.
  - For a Storefront API connection, `valid_to` uses `getStorefrontApiSessionTokenValidityInSeconds()`.
  - For a Storefront API connection, checks the response after `expandResponse()` of the processor plugin, because a custom `processorPluginClass` can change the start URL: `startPageUrl` must start with `connection.frontendStartUrl`, followed by `?` or `&`, and its `session` parameter must equal the session token (`StartUrlValidator.php:30-34`). When it does not, returns the error response and logs `ERROR_START_URL_INVALID` with the plugin class.
  - For a Yves connection, `startPageUrl` stays `/punchout-cxml-start?session={token}`.
- `processPunchoutOciLoginRequest()`:
  - Returns `ERROR_CONNECTION_NOT_FOUND` when `connection.isApi` differs from `PunchoutOciLoginRequest.isApiRequest`. Logs `ERROR_CONNECTION_CHANNEL_MISMATCH`.
  - Generates a session token and `valid_to` for the OCI session, with `getSessionTokenLength()` and `getSessionTokenValidityInSeconds()` (Yves connection) or `getStorefrontApiSessionTokenValidityInSeconds()` (Storefront API connection).
  - For a Storefront API connection, `redirectUrl` is `{connection.frontendStartUrl}?session={token}`. Returns an error response and logs `ERROR_FRONTEND_START_URL_MISSING` when the URL is empty.
  - For a Storefront API connection, checks the session after `resolveSession()` of the processor plugin, because a custom `processorPluginClass` can skip the token generator: the session must have a session token. When it has none, returns the error response and logs `ERROR_START_URL_INVALID` with the plugin class. The module builds `redirectUrl` itself, so the plugin cannot change it.
  - For a Yves connection, `redirectUrl` stays `getOciDefaultStartUrl()`.
- `createPunchoutConnection()`, `updatePunchoutConnection()`, `findPunchoutConnectionById()`, `getPunchoutConnectionCollection()`: persist and return `isApi` and `frontendStartUrl`.

#### Client `PunchoutGatewayClientInterface`

```php
/**
 * Specification:
 * - Sends the PunchOut session token to Zed to find its session.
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
 * - Builds the cXML transfer-back form data from the quote.
 * - Sets the action URL to `QuoteTransfer.punchoutSession.browserFormPostUrl`.
 * - Sets the `cxml-urlencoded` field to the cXML `PunchOutOrderMessage` of the quote.
 * - Returns `null` when the quote has no browser form post URL or the `PunchOutOrderMessage` is empty.
 *
 * @api
 */
public function mapCxmlFormData(QuoteTransfer $quoteTransfer): ?PunchoutFormDataTransfer;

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
| `Zed\...\Communication\Plugin\Oauth\PunchoutSessionOauthRequestGrantTypeConfigurationProviderPlugin` | `OauthRequestGrantTypeConfigurationProviderPluginInterface` | `OauthDependencyProvider::getOauthRequestGrantTypeConfigurationProviderPlugins()` | `isApplicable()`: `true` only when `OauthRequest.grantType` is `punchout_session` and `GlueAuthenticationRequestContext.requestApplication` is `GLUE_STOREFRONT_API_APPLICATION` (D5). `getGrantTypeConfiguration()`: identifier `punchout_session` and `fullyQualifiedClassName` `PunchoutSessionGrantType`. Reference: `CustomerIdentityProviderOauthRequestGrantTypeConfigurationProviderPlugin`. |
| `Zed\...\Communication\Plugin\Oauth\PunchoutSessionOauthUserProviderPlugin` | `OauthUserProviderPluginInterface` | `OauthDependencyProvider::getUserProviderPlugins()` | `accept()`: true for grant type `punchout_session`. `getUser()`: consumes the token through the Business model `PunchoutSessionTokenConsumer` (factory call, no facade method): one conditional update expires the token (D6); a used, expired or unknown token, a connection that is inactive or not a Storefront API connection, or a missing customer gives `isSuccess=false`, and the token stays expired; on success sets `customerReference`, calls `OauthCustomerConnectorFacade::getCustomerImpersonationOauthUser()` and adds `punchout_expires_at` (now plus `getStorefrontApiCustomerTokenTtl()`) to the customer identifier (D19); on failure returns `isSuccess=false`. The user provider adds the marker, because only it knows that the session is valid: the grant gets only the user identifier, and the token is already used at that point. A customer has only one PunchOut session at a time. |
| `Zed\...\Communication\Plugin\Oauth\PunchoutSessionOauthScopeProviderPlugin` | `OauthScopeProviderPluginInterface` | `OauthDependencyProvider::getScopeProviderPlugins()` | `accept()`: true for grant type `punchout_session`. `getScopes()`: returns `OauthCustomerConnectorFacade::getScopes()` (plain customer scopes, not the impersonation scopes of `getCustomerImpersonationScopes()`). |
| `Zed\...\Communication\Plugin\Oauth\PunchoutIdCompanyUserOauthRequestGrantTypeConfigurationProviderPlugin` | `OauthRequestGrantTypeConfigurationProviderPluginInterface` | `OauthDependencyProvider::getOauthRequestGrantTypeConfigurationProviderPlugins()`, before the core `idCompanyUser` plugin | `isApplicable()`: `true` only when `OauthRequest.grantType` is `idCompanyUser`, `OauthRequest.punchoutExpiresAt` is set and the request application is `GLUE_STOREFRONT_API_APPLICATION`. `getGrantTypeConfiguration()`: identifier `idCompanyUser`, `fullyQualifiedClassName` `PunchoutIdCompanyUserGrantType` (D19). |
| `Client\...\Plugin\Oauth\PunchoutCompanyUserOauthRequestExpanderPlugin` | `OauthRequestExpanderPluginInterface` (new, `OauthExtension`) | `OauthDependencyProvider::getOauthRequestExpanderPlugins()` (Client) | Calls the Client model `CompanyUserOauthRequestExpander` through the factory (no Client method, no Zed request). For the grant type `idCompanyUser` with `punchout_expires_at` in `OauthRequest.identityClaims`: copies the value to `punchoutExpiresAt` and sets `glueAuthenticationRequestContext.requestApplication` to `GLUE_STOREFRONT_API_APPLICATION`. Does nothing for other grant types and for a token without the marker (D19). |
| `Glue\...\Plugin\CartsRestApi\PunchoutRestCartAttributesMapperPlugin` | `RestCartAttributesMapperPluginInterface` | `CartsRestApiDependencyProvider::getRestCartAttributesMapperPlugins()` (Glue) | Sets `isPunchout` and `punchoutProtocol` from `QuoteTransfer.punchoutSession`. |
| `Glue\...\Plugin\PunchoutGateway\DefaultCxmlPunchoutFormHandlerPlugin` | `Glue\...\Dependency\Plugin\PunchoutFormHandlerPluginInterface` (new) | `PunchoutGatewayDependencyProvider::getPunchoutFormHandlerPlugins()` (Glue) | `isApplicable()`: `true` when the PunchOut data of the quote has a cXML setup request. `handle()`: `PunchoutGatewayService::mapCxmlFormData()` (D20). |
| `Glue\...\Plugin\PunchoutGateway\DefaultOciPunchoutFormHandlerPlugin` | `Glue\...\Dependency\Plugin\PunchoutFormHandlerPluginInterface` (new) | `PunchoutGatewayDependencyProvider::getPunchoutFormHandlerPlugins()` (Glue) | `isApplicable()`: `true` when the PunchOut data of the quote has an OCI login request. `handle()`: `PunchoutGatewayService::mapOciFormData()` (D20). |

`PunchoutSessionGrantType` (Zed Business, `League\Grant`): extends `League\OAuth2\Server\Grant\AbstractGrant` and implements `Spryker\Zed\Oauth\Business\Model\League\Grant\GrantTypeInterface` (`GrantTypeBuilder` requires it). Follows `CustomerImpersonationGrantType`. Requires the request parameter `punchout_session_token`. Throws `invalidRequest` when the parameter is missing. Calls `UserRepositoryInterface::getUserEntityByRequest()` (Zed `Oauth`), which runs the user provider plugins. Emits `USER_AUTHENTICATION_FAILED` and throws `invalidCredentials` when the user provider returns no user. Issues the access token with the TTL `punchout_expires_at` of the user identifier minus now (`PunchoutAccessTokenTtlTrait`), and no refresh token (D4). The user provider plugin adds the PunchOut marker to the customer identifier (D19).

`PunchoutIdCompanyUserGrantType` (Zed Business, `League\Grant`): extends `Spryker\Zed\OauthCompanyUser\Business\League\Grant\IdCompanyUserGrantType`. Requires the request parameter `punchout_expires_at`. Throws `invalidRequest` when `punchout_expires_at` is reached. Issues the access token with the TTL `punchout_expires_at` minus now (`PunchoutAccessTokenTtlTrait`), as `PunchoutSessionGrantType` does, and does not call `issueRefreshToken()`. Adds `punchout_expires_at` to the company user identifier of the new token (D19).

#### Back Office

| Component | Change |
|---|---|
| `PunchoutConnectionFormType` | New field `isApi`: `ChoiceType`, expanded (radio group), label "Channel", choices "Yves" (`false`, default) and "Storefront API" (`true`). New field `frontendStartUrl`: `TextType`, label "Frontend start URL". Server-side validation: `NotBlank` and `Url` (protocol `https`) when `isApi = true`. |
| `PunchoutOciConfigurationFormType` | For `isApi = true`, the form method is `POST`. A submitted `GET` is replaced by `POST`. The OCI sub-form has no access to `isApi` today: `PunchoutConnectionFormType` passes `isApi` as a new option, or replaces `GET` with `POST` in a `PRE_SUBMIT` (or `SUBMIT`) listener. A `POST_SUBMIT` listener cannot change the data. An empty `formMethod` stays allowed (default `POST`). |
| `assets/Zed/js/modules/main.js` (called from `create.js`, `edit.js`) | Show the "Frontend start URL" field and set `required` when "Storefront API" is selected. Hide it otherwise. Hide the OCI `GET` choice for "Storefront API". |
| `PunchoutConnectionTable` | New column "Channel" ("Yves" / "Storefront API"). The table decodes `spy_punchout_connection.configuration` for each row. |
| View page (`Presentation/View/index.twig`) | Shows the channel and, for "Storefront API", the frontend start URL. |
| `data/translation/Zed/en_US.csv`, `de_DE.csv` | New labels, choices, help texts and validation messages. |
| `assets/Zed/js/modules/main.js` | **Found during manual testing (task 3).** The label of the "Frontend start URL" field had no `*` for "Storefront API". The server renders the field with `required = false`, because the field is mandatory only for one channel, so the label has no `required` class. The Zed CSS shows the `*` only for `label.required`. Fix: the channel toggle also sets the `required` class of the label for "Storefront API" and removes it for "Yves". |
| `PunchoutOciConfigurationFormType`, `PunchoutCxmlConfigurationFormType` | **Found during manual testing (task 3).** On the connection edit page, 1Password offered to fill or save a login. It treats these fields as a login form: OCI "Username Field Name" and "Password Field Name" (names contain "username" and "password"), cXML "Sender Identity" and "Sender Shared Secret" (password input). 1Password ignores `autocomplete="off"` and `new-password`. Fix: the four fields get the attribute `data-1p-ignore`. The fields of the credential form keep the password manager behaviour, because they hold real buyer credentials. |

#### Storefront API endpoints

| Method and path | Type | Security | Success | Errors |
|---|---|---|---|---|
| `POST /punchout-cxml-setup`, `POST /punchout-cxml-setup/{connectionSlug}` | API Platform operation, processor, `xml` input | Public, cXML shared secret, Storefront API connection | `200` cXML `PunchOutSetupResponse` | `401` cXML `Status` with error code (same as Yves) |
| `POST /punchout-gateway/oci/{connectionSlug}` | API Platform operation, processor, `form` input | Public, OCI credentials, Storefront API connection | `302` to the frontend start URL | `401` empty body; `405` for GET |
| `POST /punchout-sessions` | API Platform resource, processor | Public | `201` `accessToken`, `tokenType`, `expiresIn`, `cartId`, `storeName`, `protocol` (no refresh token, D4) | `401` code `4801` (generic), `422` request validation |
| `GET /punchout-cart-transfers/{cartId}` | API Platform resource, provider | `is_granted('ROLE_CUSTOMER')` | `200` `actionUrl`, `formTarget`, `fields` | `401` invalid token, `403` missing token, `404` code `4802` (not found, no permission, or not owned), `422` code `4803` (not a PunchOut cart, or unsupported protocol) |
| `GET /carts`, `GET /carts/{cartId}` | Extension of `carts` | Existing | Read-only `isPunchout`, `punchoutProtocol` | Existing |
| `POST /company-user-access-tokens` | Existing core resource, new expander plugin (D19) | Existing | With a PunchOut token: `201` without `refreshToken`, `expiresIn` up to the end of the PunchOut session. With a normal token: unchanged | Existing |

Resource files: `resources/api/storefront/punchout-cxml-setups.resource.yml`, `punchout-oci-logins.resource.yml`, `punchout-sessions.resource.yml`, `punchout-cart-transfers.resource.yml`, `carts.resource.yml`. The `punchout-cart-transfers` resource declares its identifier property for `{cartId}`. In this spec, `{cartId}` is the cart UUID. The existing `carts` resource names its identifier and URI variable `uuid` (`GET /carts/{uuid}`). The project needs no route file. The `uriTemplate` paths of the protocol operations use the same placeholder and slug requirement as the Yves routes in `PunchoutGatewayRouteProviderPlugin`. The OCI connection is found by the full request path.

#### Yves

- `CxmlController::setupAction()` and `OciController::indexAction()` set `isApiRequest = false` on the request transfer.
- `PunchoutFormDataBuilder` still runs the form handler plugins. `DefaultCxmlPunchoutFormHandlerPlugin` calls `PunchoutGatewayService::mapCxmlFormData()`, and `DefaultOciPunchoutFormHandlerPlugin` calls `mapOciFormData()`, through the factory method `getPunchoutGatewayService()`. The plugins detect the protocol only in `isApplicable()`. The proxy classes `CxmlFormFieldBuilder` and `OciFormFieldBuilder`, their interfaces and the factory methods `createCxmlFormFieldBuilder()` and `createOciFormFieldBuilder()` are removed.
- `CxmlController::buildResponse()` calls `PunchoutGatewayService::buildCxmlSetupResponseXml()` once and selects the HTTP status code by `isSuccess`. The proxy class `CxmlResponseBuilder`, its interface and the factory method `createCxmlResponseBuilder()` are removed.
- The routes of the controllers and the interface `PunchoutFormHandlerPluginInterface` do not change.

### 2.9 Test Coverage Outline

The tests are in 4 groups (D17). Each group has a location and a CI that runs it.

| Group | Location | Runs in | Needs |
|---|---|---|---|
| A. Module functional tests | `tests/SprykerEcoTest/{Zed,Client,Service,Yves}/PunchoutGateway/` | Module CI | Database service |
| B. Module Glue unit tests | `tests/SprykerEcoTest/Glue/PunchoutGateway/` | Module CI | Nothing. Plain `Codeception\Test\Unit`, stubbed clients, no database, no Glue application |
| C. Storefront API logic tests (tier 1) | `tests/SprykerEcoTest/Glue/PunchoutGateway/StorefrontApi/Logic/`, suite `StorefrontApiLogic` | Suite CI | Generated resource classes (`api:generate`), container of the Glue application, stubbed clients |
| D. Storefront API integration tests (tier 2) | `tests/SprykerEcoTest/Glue/PunchoutGateway/StorefrontApi/Integration/`, suite `StorefrontApiIntegration` | Suite CI | Booted Glue application on SQLite, in-process Zed. `#[CoversApiOperation]` on each test |

Codeception configuration:

- `tests/SprykerEcoTest/Glue/PunchoutGateway/codeception.yml`: group B. No suite uses `path: .`, because `StorefrontApi/` has its own configuration.
- `tests/SprykerEcoTest/Glue/PunchoutGateway/StorefrontApi/codeception.yml`: groups C and D, suites `StorefrontApiLogic` (umbrella `StorefrontApiLogicHelper`) and `StorefrontApiIntegration` (umbrella `StorefrontApiIntegrationHelper` with `environmentModule: '\PyzTest\Shared\Testify\Helper\Environment'`, then `ApiPlatformHelper` with `mode: 'project'`, `apiType: 'Storefront'`). The module root `codeception.yml` does not include this file, so the module CI does not run groups C and D.
- The suite runs groups C and D with `vendor/bin/codecept run -c vendor/spryker-eco/punchout-gateway/tests/SprykerEcoTest/Glue/PunchoutGateway/StorefrontApi/codeception.yml StorefrontApiLogic` (and `StorefrontApiIntegration`).

Reference for groups C and D: `src/SprykerFeature/AgenticCommerce/tests/SprykerFeatureTest/Glue/AgenticCommerce/StorefrontApi/codeception.yml` (module-level Storefront API suite that the suite CI runs), `tests/PyzTest/Glue/Wishlists/` and `src/Spryker/ApiPlatform/tests/README.md`. Reference for group B: `src/Spryker/QuoteRequestsRestApi/tests/SprykerTest/Glue/QuoteRequestsRestApi/StorefrontApi/QuoteRequestsStorefrontProcessorTest.php`.

#### A. Module functional tests

| Tested class or flow | Cases |
|---|---|
| `PunchoutSessionOauthUserProviderPlugin::getUser()` | Valid token: success, user identifier with the customer and `punchout_expires_at`, `valid_to` is now. Second call: failure. Expired token: failure. Unknown token: failure. Yves connection: failure, token expired. Inactive connection: failure, token expired. Session without a customer (`fk_customer` is `null`): failure, token expired. A deleted customer is not a test case: the foreign key `spy_punchout_session.fk_customer` has `onDelete="CASCADE"`, so the session row is deleted with the customer. |
| Second consumption of one token (atomic update) | Two consumptions of one token: exactly one success. The single conditional `UPDATE` (affected rows = 1) gives the guarantee. The test asserts that the second call gets 0 affected rows. Real parallel execution is not tested (AC6). |
| `PunchoutGatewayFacade::getPunchoutSessionByToken()` | Valid token: returns protocol, store, quote UUID; session unchanged. Expired or used token: failure. Unknown token: failure. Token of a Yves connection: failure, token not changed. |
| `PunchoutGatewayFacade::startPunchoutCxmlSession()` | Token of a Storefront API connection: error. Token of an OCI session: error. Token of a Yves cXML session: success (unchanged). Unknown token: the log context has the first 6 characters of the token, not the full token. |
| Session token generator | The token has exactly `getSessionTokenLength()` hex characters, also for an odd length and for the maximum 128 (D15). |
| `PunchoutGatewayFacade::processPunchoutCxmlSetupRequest()` | Storefront API connection and request: absolute `StartPage` with token. Yves connection and request: relative Yves start URL. Channel mismatch in both directions: error response. Storefront API connection without URL: error response. Token length and validity from the config. Storefront API connection with a stub processor plugin that sets no start URL, a Yves start URL or an empty `session` parameter: error response, `ERROR_START_URL_INVALID` logged with the plugin class. |
| `PunchoutGatewayFacade::processPunchoutOciLoginRequest()` | Session has token and `valid_to`. Token length and validity from the config. Storefront API connection: redirect URL with token. Yves connection: `getOciDefaultStartUrl()`. Channel mismatch in both directions: `ERROR_CONNECTION_NOT_FOUND`. Storefront API connection without URL: error response. Yves endpoints with `isApiRequest = false` and a Storefront API connection: error response. Storefront API connection with a stub processor plugin whose `resolveSession()` sets no session token: error response, `ERROR_START_URL_INVALID` logged with the plugin class. |
| `PunchoutGatewayFacade::createPunchoutConnection()`, `updatePunchoutConnection()`, `findPunchoutConnectionById()` | `isApi` and `frontendStartUrl` are saved and read. A connection without the keys reads as `isApi = false`. |
| `OauthFacade::processAccessTokenRequest()` with grant `punchout_session` | With the Storefront API context: valid token: access token, no refresh token, customer identifier same as a password-grant token. Customer with 2 company users, the second one is the default company user: the identifier has the company user of the default (`id_company_user`), the same as the password-grant token of the customer. Replay: invalid. Missing parameter: invalid. Token of a Yves connection: invalid. Without a context: `unsupported_grant_type`, token not consumed. With the context of another application (`GLUE_BACKEND_API_APPLICATION`): `unsupported_grant_type`, token not consumed. `expiresIn` of the access token equals `punchout_expires_at` of the identifier minus now, by default `getStorefrontApiCustomerTokenTtl()`, not the global OAuth TTL. A changed `getStorefrontApiCustomerTokenTtl()` changes `expiresIn`. Covers the grant type, the user provider, the scope provider and the configuration provider plugins. |
| `OauthFacade::processAccessTokenRequest()` with grant `idCompanyUser` (D19) | With `punchoutExpiresAt` and the Storefront API context: access token, no refresh token, TTL `punchoutExpiresAt` minus now, identifier with `punchout_expires_at` and with the requested company user. Company user of another customer: invalid. Inactive company user: invalid. `punchoutExpiresAt` reached: invalid. Without `punchoutExpiresAt`: the core grant, refresh token and global TTL. Without the PunchOut provider plugin in the stack: core behaviour (shows the wiring dependency). |
| `Zed\PunchoutGatewayConfig`, `Yves\PunchoutGatewayConfig::isLoggingEnabled()` | Stored values under the `integrations:punchout:…` keys are returned for logging, token validity and token length (D16). Deprecated methods return the same values. `getStorefrontApiSessionTokenValidityInSeconds()` returns 60. A Storefront API connection gets `valid_to` from it, also when the Back Office token validity has a value. `getStorefrontApiCustomerTokenTtl()` returns `PT1H`. |
| `PunchoutConnectionFormType` | "Storefront API" without URL: invalid. "Storefront API" with `http://` URL: invalid. "Storefront API" with `https://` URL: valid. "Yves" without URL: valid. OCI "Storefront API" with `GET` or an empty method: saved as `POST`. |
| `PunchoutConnectionTable` | Column "Channel" shows the translated "Channel: Yves" for a connection without the key and the translated "Channel: Storefront API" for `isApi = true`. |
| `PunchoutGatewayService::mapCxmlFormData()` | cXML quote: action URL and `cxml-urlencoded` field with the `PunchOutOrderMessage`. No browser form post URL: `null`. No items: `null`. |
| `PunchoutGatewayService::mapOciFormData()` | OCI quote: action URL and OCI fields. OCI `~TARGET`: form target. The `null` cases stay in `OciFormDataMapperTest`. |
| `PunchoutGatewayService::buildCxmlSetupResponseXml()` | Success document, error document. |
| `PunchoutGatewayClient::getPunchoutSessionByToken()` | Returns the Zed response through the gateway. |
| `PunchoutCompanyUserOauthRequestExpanderPlugin::expand()` | Grant `idCompanyUser`, claims with the marker: `punchoutExpiresAt` and the Storefront API context in the `OauthRequest`. Claims without the marker: `OauthRequest` unchanged. Other grant type with the marker: `OauthRequest` unchanged. |
| Existing Yves tests (form handler plugins, security header plugins, session writer) | All existing Yves tests pass. |

#### B. Module Glue unit tests

The tests create the class with `new`, a stubbed Client and the real Service. They need no generated resource class. The protocol processors get the request through the `request` key of the context.

| Tested class | Cases |
|---|---|
| `Api\Storefront\Processor\PunchoutCxmlSetupsStorefrontProcessor` | Client success: `200`, `Content-Type: text/xml`, cXML `PunchOutSetupResponse` body. Client failure: `401`, cXML error document, no exception. The request transfer has `isApiRequest = true` and the raw XML body. |
| `Api\Storefront\Processor\PunchoutOciLoginsStorefrontProcessor` | Client success: `302`, `Location` is the redirect URL. Client failure, or success without a redirect URL: `401`, empty body, no exception. The request transfer has `isApiRequest = true` and the form fields. |
| `Plugin\CartsRestApi\PunchoutRestCartAttributesMapperPlugin` | PunchOut quote: `isPunchout=true`, protocol. Quote without session: `false`, `null`. |

#### C. Storefront API logic tests (tier 1)

The tests take the processor or the provider from the container and call `process()` or `provide()` directly. They stub `PunchoutGatewayClient`, `OauthClient` and `CartsRestApiClient`.

| Tested class | Cases |
|---|---|
| `PunchoutSessionsStorefrontProcessor` | Context read fails: `4801`, grant not called. Grant invalid: `4801`. Success: resource with all attributes from the context and the OAuth response. The OAuth request has grant type `punchout_session`, the token and `glueAuthenticationRequestContext.requestApplication = GLUE_STOREFRONT_API_APPLICATION`. |
| `PunchoutCartTransfersStorefrontProvider` | Cart not found: `4802`. Cart of another customer: `4802`. Cart without PunchOut session: `4803`. Unsupported protocol: `4803`. cXML cart: `cxml-urlencoded` field. OCI cart: OCI fields and `formTarget`. |

#### D. Storefront API integration tests (tier 2)

Each test carries `#[CoversApiOperation]` for the operation and the status it asserts. The contract gate `api:contract:coverage` needs a test for each declared response and for each error code `4801`–`4803`.

| Operation | Cases |
|---|---|
| `POST /punchout-cxml-setup/{connectionSlug}` | Storefront API connection: `200`, `StartPage` with token. Yves connection: `401` error status. Bad secret: `401` error status. Bad XML: `401` error status. Request with `Accept: text/xml`: `200` cXML, not `406`. Every error response is a cXML document, not a JSON:API error body. |
| `POST /punchout-gateway/oci/{connectionSlug}` | Storefront API connection: `302` with token. Yves connection: `401` empty. Bad credentials: `401` empty, not a JSON:API error body. GET: `405`. |
| `POST /punchout-sessions` | Valid: `201` with all attributes, no `refreshToken`. Replay: `401` code `4801`. Unknown: `401` code `4801`. Missing `sessionToken`: `422`. Valid token only in the query string, empty body: `422`, token not consumed. |
| `GET /punchout-cart-transfers/{cartId}` | cXML cart: `cxml-urlencoded` field. OCI cart: OCI fields. Cart of another customer (also a shared cart): `404` code `4802`. Normal cart: `422` code `4803`. No token: `403`. Invalid token: `401`. |
| `GET /carts/{cartId}` | PunchOut cart: `isPunchout=true`, protocol. Normal cart: `false`, `null`. |
| `POST /company-user-access-tokens` (D19) | Customer with 2 company users A (default) and B. The tests read the company user from the decoded identifier of the returned token (`OauthClient::validateOauthAccessToken()`, `oauthUserId`). Token of `POST /punchout-sessions`: company user A. Switch to B with the PunchOut token: `201` without `refreshToken`, company user B, `expiresIn` not after the end of the PunchOut session. Switch back to A with the switched token: `201`, company user A, same end, no `refreshToken`. With the switched token, `GET /carts/{cartId}` of the PunchOut cart works. Company user of another customer: `401`. Password-grant token: `201` with `refreshToken`, the global TTL and the requested company user. |
| `/carts`, `/cart-items` with the issued token | Token from `POST /punchout-sessions`: `GET /carts/{cartId}` and adding an item to the PunchOut cart succeed (AC7). |

#### Review and manual checks

| Item | Cases |
|---|---|
| `readme.md` "Headless integration" section | Backend steps (FR8), frontend responsibilities (FR9), OCI POST-only rule (D11), project route override note, customer token validity set to the average PunchOut session length, no refresh token and the frontend behaviour when the access token expires (D4), company user switch and the plugin order (D19), Back Office as the only place for the logging and the release note items of D16 (AC16). |
| Demo pages `public/Yves/punchout-*` | cXML and OCI flows end to end with the demo Storefront API connections (AC17). The browser `required` check of the frontend start URL field (AC12). |

#### CI

- Module CI (`.github/workflows/ci.yml`): today it runs translation parity, `composer validate`, `composer install`, `codecept build` and `cs-check`, and no tests. After the change it also runs groups A and B. Group A needs a database service. `codeception.yml` includes the new Client and Glue suites.
- Suite CI: runs groups C and D from the module configuration (see above). For this, the step "Run API Platform project test suites" of the suite `.github/workflows/ci.yml` also reads `vendor/spryker-eco/*/tests/SprykerEcoTest/Glue/*/*/codeception.yml` (section 2.2, demo shop). The suite CI also runs the project gate `api:contract:coverage` (`config/GlueStorefront/packages/spryker_api_platform.php`). The gate enforces every generated Storefront resource, so the PunchOut resources fail the gate until the group D tests exist. The gate reads the annotations from `vendor/spryker-eco` (`spryker_api_platform.php`, `sourceDirectories`).

### 2.10 Risks and Open Questions

#### Risks

| Risk | Impact | Mitigation |
|---|---|---|
| The session token leaks through the URL (browser history, `Referer`, logs). | High | Single use, short validity (60 s for Storefront API connections), no full token in the logs, token only in the request body of `POST /punchout-sessions`, the frontend removes `?session=` after the exchange, `Referrer-Policy: no-referrer` documented (FR9). |
| A project route with the same path overwrites a PunchOut API Platform operation. | Low | Project decision. The readme "Headless integration" section explains it. |
| The module CI runs no tests today. The Storefront API tests need generated resource classes and a booted Glue application, which the module CI does not have. | Low | The module CI runs only the functional tests (database service) and the Glue unit tests. The Storefront API logic and integration tests run in the suite CI (D17, section 2.9). |
| Code other than the processor calls the `punchout_session` grant through `OauthClient::processAccessTokenRequest()`. The Storefront API `/token` endpoint does not accept the grant. | Low | The grant is available only with the Storefront API request context (`isApplicable()`), and it accepts only a valid, unused token of an active Storefront API connection (D5). |
| The customer tokens stay valid after transfer-back. | Low | Accepted (D4). The grant issues only an access token until the session end (now + `getStorefrontApiCustomerTokenTtl()`, default `PT1H`), and no refresh token. The readme tells projects to set it to the average PunchOut session length. The frontend discards the tokens after the form submit. |
| The customer identifier differs from password-grant tokens (company user context). | Low | Both paths run the same customer expanders: `Customer::get()` (password path) and `CustomerReader::getCustomerByCriteria()` with `withExpanders` (PunchOut path) call `customerExpander->expand()`. So both tokens carry the same default company user. The functional test compares the identifiers with a customer with 2 company users. |
| The project does not wire the PunchOut expander plugin or the PunchOut provider plugin, or wires the provider plugin after the core plugin. Then a PunchOut token gets a normal long-lived token with a refresh token through `POST /company-user-access-tokens`. | Medium | The readme lists both plugins and the order. The suite integration test (group D) fails when the wiring is missing (D19). |
| The core changes of D19 (`oauth-extension`, `oauth`, `company-user-auth-rest-api`, `oauth-company-user`) need a release before the module. | Medium | The module requires the minimum versions. The core changes are minor releases: without plugins, the behaviour is unchanged. |
| A project registers the legacy `CompanyUserAccessTokensResourceRoutePlugin` (Glue REST API). The legacy resource runs the expander plugins through `OauthClient`, but sets no `identityClaims` (decision of task 6). So the PunchOut plugin does nothing there. So a PunchOut token gets a normal long-lived token with a refresh token through the legacy `POST /company-user-access-tokens`. | Medium | Open, no mitigation decided yet. |
| The JWT payload is readable by the frontend. It shows `punchoutExpiresAt`. | Low | The marker has no session ID, so the token does not show the number of PunchOut sessions (D19). The value does not give access: the token signature protects it. |
| A project with a custom `processorPluginClass` bypasses the token generator and the start URL resolver. They run only through the processor plugins (`resolveSession()`, `expandResponse()`). The channel check in the processors is not affected. | Low | For a Storefront API connection, the processors check the result after the plugin: cXML `startPageUrl` starts with `frontendStartUrl` and its `session` parameter is the non-empty session token, OCI session has a token. Otherwise error response and `ERROR_START_URL_INVALID` log with the plugin class. So a custom plugin cannot send the browser to Yves by mistake. The readme explains the check for projects with custom processor plugins. |
| `CartsRestApiClient::findQuoteByUuid()` must return the quote with `punchoutSession`. Code check: `CartsRestApi` calls `QuoteFacade::findQuoteByUuid()`. The `Quote` `QuoteReader` runs `PunchoutSessionQuoteExpanderPlugin` (wired in the project `QuoteDependencyProvider::getQuoteExpanderPlugins()`). | Low | Confirm in the first Storefront API test of `punchout-cart-transfers`. |
| Values stored under the old configuration keys (`punchout_gateway:…`) are not read after the bugfix (D16). The environment value for logging has no effect any more. | Low | Accepted BC break. Release note and readme: save the PunchOut settings again, check the values saved since 1.1.0, set the logging in the Back Office (D16). |
| A manual database change removes `frontendStartUrl` from a Storefront API connection. | Low | Setup and login fail with `401` and a log entry (acceptance criterion 14). |

#### Open questions

None

### 2.11 Phase 2 Scope

Not part of this release. The items are for integrations that need maximum security. Phase 1 limits the token lifetime only through the short validity (D4) and the session end in the marker, after which no company user switch is possible (D19).

Constraints:

- No key-value storage and no Zed call for each token validation. Both are too expensive.
- Core validates an access token only by its signature and expiry. `AccessTokenRepository::isAccessTokenRevoked()` returns `false`. So a closed session cannot reject the token itself.

Items:

1. Session invalidation endpoint (optional). The frontend calls it, for example after the transfer-back. The endpoint marks the PunchOut session as closed. The marker has no session reference (D19), so the endpoint needs one in the token, for example a session UUID. After the close:
   - Every call that reads the PunchOut session fails. Candidates: `GET /punchout-cart-transfers/{cartId}`, the company user switch with a PunchOut token (the `PunchoutIdCompanyUserGrantType` must then read the session), and the cart calls that load the session through `PunchoutSessionQuoteExpanderPlugin`. The phase 2 design confirms the list.
   - Other calls work until the access token expires.
   - The frontend reads the transfer-back data before it closes the session.
2. Scheduled command that invalidates the tokens of closed PunchOut sessions. To clarify in phase 2: because of the second constraint, the command needs a token state that the validation reads, or it can only act on persisted data (for example refresh tokens, which PunchOut does not issue).

Phase 2 also decides how the closed state is persisted (a new column of `spy_punchout_session`, or a flag in `session_data`).
