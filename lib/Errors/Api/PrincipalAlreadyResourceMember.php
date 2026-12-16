<?php

namespace OCA\OrganizationFolders\Errors\Api;

use OCA\OrganizationFolders\Model\Principal;
use OCA\OrganizationFolders\Db\Resource;
use OCA\OrganizationFolders\Enum\PrincipalType;

class PrincipalAlreadyResourceMember extends ApiError {
	public function __construct(
		public readonly Principal $principal,
		public readonly Resource $resource,
	) {
		$parameters = [
			$principal->getFriendlyName(),
			$principal->getId(),
			$resource->getName(),
			$resource->getId(),
		];

		if($principal->getType() === PrincipalType::USER) {
			parent::__construct(
				...$this->t('The user "%1$s" (id: %2$s) has already been added to resource "%3$s" (id: %4$s)', $parameters));
		} else if($principal->getType() === PrincipalType::GROUP) {
			parent::__construct(
				...$this->t('The group "%1$s" (id: %2$s) has already been added to resource "%3$s" (id: %4$s)', $parameters),
			);
		} else if($principal->getType() === PrincipalType::ORGANIZATION_MEMBER) {
			parent::__construct(
				...$this->t('The organization members of "%1$s" (id: %2$s) have already been added to resource "%3$s" (id: %4$s)', $parameters),
			);
		} else if($principal->getType() === PrincipalType::ORGANIZATION_ROLE) {
			parent::__construct(
				...$this->t('The organization role "%1$s" (id: %2$s) has already been added to resource "%3$s" (id: %4$s)', $parameters),
			);
		}
	}
}
