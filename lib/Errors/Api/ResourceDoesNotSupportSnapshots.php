<?php

namespace OCA\OrganizationFolders\Errors\Api;

use OCA\OrganizationFolders\Db\Resource;

class ResourceDoesNotSupportSnapshots extends ApiError {
	public function __construct(
        public readonly Resource $resource,
    ) {
		parent::__construct(
			...$this->t('Resource "%1$s" (ID: %2$s) does not support restoring from snapshots', [
				$resource->getName(),
				$resource->getId(),
			])
		);
	}
}
