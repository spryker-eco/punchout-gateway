# PunchOut Storefront API demo

`punchout-demo.js` simulates a procurement system and a headless shop.
Use it to test the PunchOut Storefront API in a browser, for cXML and OCI.
The demo is for local use only.

## Requirements

- Node.js 18 or later, and `openssl`. The demo has no npm dependencies.
- A running shop with the PunchOut plugins from section 2.2 of the [technical specification](../CC-41700-punchout-storefront-api-tech-spec.md).

## 1. Create the connections

In the Back Office, open **PunchOut Connections** and create two connections.
Use these values in both connections:

| Field | Value |
|---|---|
| Active | Yes |
| Channel | Storefront API |
| Frontend start URL | `https://localhost:4171/shop` |
| Processor Plugin Class | The default plugin of the protocol |

Set these values for each protocol:

| Protocol | Field | Value |
|---|---|---|
| cXML | Sender Identity | `E2eApiIdentity` |
| cXML | Sender Shared Secret | `e2e-shared-secret` |
| OCI | Request URL | `e2e-api` |

For the OCI connection, open the **View** page and add a credential:

- Username: `e2e-buyer`
- Password: `e2e-oci-pass`
- Customer ID: an existing customer

## 2. Start the demo

`BUYER_EMAIL` is the email of an existing customer. Only cXML uses it.

```bash
BUYER_EMAIL=<customer email> node punchout-demo.js
```

## 3. Run the flow

1. Open `https://localhost:4171/shop` one time and accept the certificate warning. The page shows an error, because it has no session token.
2. Open `http://localhost:4170`.
3. Select **PunchOut with cXML** or **PunchOut with OCI**. The shop opens and shows the PunchOut session.
4. Select **Add 091_25873091**.
5. Select **Transfer cart**. The procurement system shows the received cart.

## Configuration

Set these environment variables to change the default values:

| Variable | Default |
|---|---|
| `API_URL` | `http://glue-storefront.eu.spryker.local` |
| `BUYER_EMAIL` | None |
| `CXML_IDENTITY` | `E2eApiIdentity` |
| `CXML_SECRET` | `e2e-shared-secret` |
| `OCI_SLUG` | `e2e-api` |
| `OCI_USERNAME` | `e2e-buyer` |
| `OCI_PASSWORD` | `e2e-oci-pass` |
| `SKU` | `091_25873091` |
| `PROCUREMENT_PORT` | `4170` |
| `SHOP_PORT` | `4171` |

If you change `SHOP_PORT`, also change the frontend start URL of the connections.

## Troubleshooting

| Problem | Check |
|---|---|
| cXML setup returns `401` | The sender identity, the shared secret, the channel, the frontend start URL and the customer email |
| OCI login shows an empty page (`401`) | The request URL, the credential, the channel and the frontend start URL |
| The shop shows `401` with code `4801` | The session token is valid for 60 seconds and works one time. Start again from the procurement system. If the error stays, check the OAuth plugins. |
| The **Transfer cart** button is missing | `PunchoutRestCartAttributesMapperPlugin` is not registered |

The shop page calls the API through a proxy in the demo. A real frontend on another host needs CORS on the Storefront API.
