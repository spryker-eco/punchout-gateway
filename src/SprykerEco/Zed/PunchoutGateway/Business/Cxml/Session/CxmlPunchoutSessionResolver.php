<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Zed\PunchoutGateway\Business\Cxml\Session;

use Generated\Shared\Transfer\PunchoutSessionTransfer;
use Generated\Shared\Transfer\PunchoutSetupRequestTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use SprykerEco\Zed\PunchoutGateway\Business\Session\SessionTokenGeneratorInterface;

class CxmlPunchoutSessionResolver implements CxmlPunchoutSessionResolverInterface
{
    public function __construct(protected SessionTokenGeneratorInterface $sessionTokenGenerator)
    {
    }

    public function resolve(
        PunchoutSessionTransfer $punchoutSessionTransfer,
        PunchoutSetupRequestTransfer $setupRequestTransfer,
        QuoteTransfer $quoteTransfer,
    ): PunchoutSessionTransfer {
        $cxmlRequest = $setupRequestTransfer->getCxmlSetupRequestOrFail();

        $punchoutSessionTransfer->setBuyerCookie($cxmlRequest->getBuyerCookie());
        $punchoutSessionTransfer->setBrowserFormPostUrl($cxmlRequest->getBrowserFormPostUrl());
        $punchoutSessionTransfer->setOperation($cxmlRequest->getOperation());
        $punchoutSessionTransfer = $this->sessionTokenGenerator->addSessionToken(
            $punchoutSessionTransfer,
            (bool)$setupRequestTransfer->getConnection()?->getIsApi(),
        );
        $punchoutSessionTransfer->getPunchoutData()->setCxmlSetupRequest(clone $setupRequestTransfer->getCxmlSetupRequest());
        $punchoutSessionTransfer->getPunchoutData()->getCxmlSetupRequest()->setSenderSharedSecret();

        return $punchoutSessionTransfer;
    }
}
