<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Service\PunchoutGateway\Builder;

use CXml\Model\CXml;
use CXml\Model\Response\PunchOutSetupResponse;
use CXml\Model\Status;
use CXml\Model\Url;
use Generated\Shared\Transfer\PunchoutSetupResponseTransfer;
use SprykerEco\Service\PunchoutGateway\Encoder\CxmlEncoderInterface;

class CxmlSetupResponseBuilder implements CxmlSetupResponseBuilderInterface
{
    public function __construct(
        protected CxmlBuilderInterface $cxmlBuilder,
        protected CxmlEncoderInterface $cxmlEncoder,
    ) {
    }

    public function buildCxmlSetupResponseXml(PunchoutSetupResponseTransfer $punchoutSetupResponseTransfer): string
    {
        if ($punchoutSetupResponseTransfer->getIsSuccess()) {
            return $this->cxmlEncoder->encodeCxml($this->buildSuccessCxml($punchoutSetupResponseTransfer));
        }

        return $this->cxmlEncoder->encodeCxml($this->buildErrorCxml($punchoutSetupResponseTransfer));
    }

    protected function buildSuccessCxml(PunchoutSetupResponseTransfer $punchoutSetupResponseTransfer): CXml
    {
        return $this->cxmlBuilder->buildCxmlPayload(
            new PunchOutSetupResponse(new Url($punchoutSetupResponseTransfer->getStartPageUrlOrFail())),
        );
    }

    protected function buildErrorCxml(PunchoutSetupResponseTransfer $punchoutSetupResponseTransfer): CXml
    {
        return $this->cxmlBuilder->buildCxmlStatus(new Status(
            (int)$punchoutSetupResponseTransfer->getStatusCodeOrFail(),
            $punchoutSetupResponseTransfer->getStatusTextOrFail(),
            $punchoutSetupResponseTransfer->getErrorMessage(),
        ));
    }
}
