<?php

declare(strict_types=1);

namespace OCA\OrganizationFolders\Model;

interface OrganizationRoleCategoryInterface extends \JsonSerializable {

	public function getId(): string;

	public function getFriendlyName(): string;

	/**
	 * @return array{"id": string, "friendlyName": string}
	 */
	public function jsonSerialize(): array;
}