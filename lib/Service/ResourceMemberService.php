<?php

declare(strict_types=1);

namespace OCA\OrganizationFolders\Service;

use Exception;

use OCP\IGroupManager;
use OCP\IGroup;
use OCP\IUserManager;
use OCP\IUser;
use OCP\IUserSession;
use OCP\IL10N;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\MultipleObjectsReturnedException;
use OCP\EventDispatcher\IEventDispatcher;

use OCA\OrganizationFolders\Errors\Api\ResourceMemberNotFound;
use OCA\OrganizationFolders\Errors\Api\PrincipalAlreadyResourceMember;
use OCA\OrganizationFolders\Errors\Api\ActionCancelled;

use OCA\OrganizationFolders\Db\ResourceMember;
use OCA\OrganizationFolders\Db\ResourceMemberMapper;
use OCA\OrganizationFolders\DTO\CreateResourceMemberDto;
use OCA\OrganizationFolders\Enum\ResourceMemberPermissionLevel;
use OCA\OrganizationFolders\Enum\PrincipalType;
use OCA\OrganizationFolders\Model\Principal;
use OCA\OrganizationFolders\Model\PrincipalFactory;
use OCA\OrganizationFolders\Model\GroupPrincipal;
use OCA\OrganizationFolders\Model\UserPrincipal;
use OCA\OrganizationFolders\Model\OrganizationRolePrincipal;
use OCA\OrganizationFolders\Events\BeforeResourceMemberCreatedEvent;
use OCA\OrganizationFolders\Events\BeforeResourceMemberUpdatedEvent;
use OCA\OrganizationFolders\Events\BeforeResourceMemberDeletedEvent;
use OCA\OrganizationFolders\Model\PrincipalFilter;
use OCA\OrganizationFolders\OrganizationProvider\OrganizationProviderManager;
use OCA\OrganizationFolders\OrganizationProvider\OrganizationProvider;

/**
 * @psalm-import-type CombinedGraphRootNode from OrganizationProvider
 * @psalm-import-type CombinedGraphNode from OrganizationProvider
 */
class ResourceMemberService extends AMemberService {
	public function __construct(
		protected readonly IGroupManager $groupManager,
		protected readonly IUserManager $userManager,
        protected readonly ResourceMemberMapper $mapper,
		protected readonly ResourceService $resourceService,
		protected readonly OrganizationFolderService $organizationFolderService,
		protected readonly PrincipalFactory $principalFactory,
		protected readonly IEventDispatcher $eventDispatcher,
		protected readonly IUserSession $userSession,
		protected readonly OrganizationProviderManager $oganizationProviderManager,
		protected readonly IL10N $l10n,
    ) {
	}

	/**
	 * @param array{
	 *   organizationFolderId: ?int,
	 *   resourceId: ?int,
	 *   permissionLevel: ?ResourceMemberPermissionLevel[],
	 *   principal: ?PrincipalFilter[]
	 * } $filters resourceId filter takes precedence over organizationFolderId filter
	 * @return array
	 * @psalm-return ResourceMember[]
	 */
	public function findAll(array $filters = []): array {
		return $this->mapper->findAll($filters);
	}

	/**
	 * Get all members grouped by their permission level (0: members, 1: managers)
	 * 
	 * @param array{
	 *   organizationFolderId: ?int,
	 *   resourceId: ?int,
	 *   permissionLevel: ?ResourceMemberPermissionLevel[],
	 *   principal: ?PrincipalFilter[]
	 * } $filters resourceId filter takes precedence over organizationFolderId filter
	 * @return array
	 * @psalm-return array{0: ResourceMember[], 1: ResourceMember[]}
	 */
	public function findAllByPermissionLevel(array $filters = []): array {
		$members = $this->findAll($filters);

		$result = [[], []];

		foreach($members as $member) {
			$result[$member->getPermissionLevel() - 1][] = $member;
		}

		return $result;
	}

	/**
	 * @param array{
	 *   organizationFolderId: ?int,
	 *   resourceId: ?int,
	 *   permissionLevel: ?ResourceMemberPermissionLevel[],
	 *   principal: ?PrincipalFilter[]
	 * } $filters resourceId filter takes precedence over organizationFolderId filter
	 * @return int
	 */
	public function count($filters = []): int {
		return $this->mapper->count($filters);
	}

	/**
	 * @param int $organizationFolderId
	 * @param array{principalType: PrincipalType} $filters
	 * @return array
	 * @psalm-return ResourceMember[]
	 */
	public function findAllTopLevelResourcesMembersOfOrganizationFolder(int $organizationFolderId, array $filters = []) {
		$mapperFilters = [
			"principalType" => $filters['principalType']?->value ?? null,
        ];

		return $this->mapper->findAllTopLevelResourcesMembersOfOrganizationFolder($organizationFolderId, $mapperFilters);
	}

	public function isUserIndividualMemberOfTopLevelResourceOfOrganizationFolder(int $organizationFolderId, string $userId): bool {
		return $this->mapper->isUserIndividualMemberOfTopLevelResourceOfOrganizationFolder($organizationFolderId, $userId);
	}

	public function getIdsOfOrganizationFoldersUserIsTopLevelResourceIndividualMemberIn(string $userId): array {
		return $this->mapper->getIdsOfOrganizationFoldersUserIsTopLevelResourceIndividualMemberIn($userId);
	}

	public function countOrganizationFolderTopLevelResourceIndividualMembers(int $organizationFolderId): int {
		return $this->mapper->countOrganizationFolderTopLevelResourceIndividualMembers($organizationFolderId);
	}

	public function hasOrganizationFolderTopLevelResourceIndividualMembers(int $organizationFolderId): bool {
		return $this->mapper->hasOrganizationFolderTopLevelResourceIndividualMembers($organizationFolderId);
	}

	public function getIdsOfOrganizationFoldersWithTopLevelResourceIndividualMembers(): array {
		return $this->mapper->getIdsOfOrganizationFoldersWithTopLevelResourceIndividualMembers();
	}

	public function getUserIdsOfOrganizationFolderTopLevelResourceIndividualMembers(int $organizationFolderId, ?int $limit = null, int $offset = 0): array {
		return $this->mapper->getUserIdsOfOrganizationFolderTopLevelResourceIndividualMembers($organizationFolderId, $limit, $offset);
	}

	private function handleException(Exception $e, array $criteria): void {
		if ($e instanceof DoesNotExistException ||
			$e instanceof MultipleObjectsReturnedException) {
			throw new ResourceMemberNotFound($criteria);
		} else {
			throw $e;
		}
	}

	public function find(int $id): ResourceMember {
		try {
			return $this->mapper->find($id);
		} catch (Exception $e) {
			$this->handleException($e, ["id" => $id]);
		}
	}

	public function findByPrincipal(int $resourceId, Principal $principal): ResourceMember {
		$principalType = $principal->getType()->value;
		$principalId = $principal->getId();
		
		try {
			return $this->mapper->findByPrincipal($resourceId, $principalType, $principalId);
		} catch (Exception $e) {
			$this->handleException($e, ["resourceId" => $resourceId, "principalType" => $principalType, "principalId" => $principalId]);
		}
	}

	public function createFromDTO(CreateResourceMemberDto $createResourceMemberDto): ResourceMember {
		$principal = $this->principalFactory->buildPrincipal($createResourceMemberDto->principalType, $createResourceMemberDto->principalId);

		return $this->create(
			resourceId: $createResourceMemberDto->resourceId,
			permissionLevel: $createResourceMemberDto->permissionLevel,
			principal: $principal,
		);
	}

	public function create(
		int $resourceId,
		ResourceMemberPermissionLevel $permissionLevel,
		Principal $principal,

		bool $skipPermssionsApply = false,
	): ResourceMember {
		$resource = $this->resourceService->find($resourceId);

		if($this->mapper->exists($resourceId, $principal->getType()->value, $principal->getId())) {
			throw new PrincipalAlreadyResourceMember($principal, $resource);
		}

		$member = new ResourceMember();

		$member->setResourceId($resource->getId());
		$member->setPermissionLevel($permissionLevel->value);
		$member->setPrincipal($principal);

		$creationTime = time();
        $member->setCreatedTimestamp($creationTime);
        $member->setLastUpdatedTimestamp($creationTime);

        // emit cancellable event before doing any changes
        $beforeEvent = new BeforeResourceMemberCreatedEvent(
            $member,
            $resource,
            $this->userSession->getUser()?->getUID(),
        );
        $this->eventDispatcher->dispatchTyped($beforeEvent);
        if ($beforeEvent->isCancelled()) {
            throw new ActionCancelled(
                $beforeEvent->getErrorMessage(),
            );
        }

		$member = $this->mapper->insert($member);

		if(!$skipPermssionsApply) {
			$this->organizationFolderService->applyAllPermissionsById($resource->getOrganizationFolderId());
		}

		return $member;
	}

	public function update(
		int $id,
		?ResourceMemberPermissionLevel $permissionLevel = null,
		?Principal $principal = null,

		bool $skipPermssionsApply = false,
	): ResourceMember {
		try {
			$member = $this->mapper->find($id);
			$resource = $this->resourceService->find($member->getResourceId());

			// emit cancellable event before doing any changes
			$beforeEvent = new BeforeResourceMemberUpdatedEvent(
				$member,
				$resource,
				$this->userSession->getUser()?->getUID(),
				$permissionLevel,
				$principal,
			);
			$this->eventDispatcher->dispatchTyped($beforeEvent);
			if ($beforeEvent->isCancelled()) {
				throw new ActionCancelled(
					$beforeEvent->getErrorMessage(),
				);
			}

            if(isset($permissionLevel)) {
                $member->setPermissionLevel($permissionLevel->value);
            }

            if(isset($principal)) {
				$member->setPrincipal($principal);
            }

            if(count($member->getUpdatedFields()) > 0) {
                $member->setLastUpdatedTimestamp(time());

				$member = $this->mapper->update($member);
            }

			if(!$skipPermssionsApply) {
				$this->organizationFolderService->applyAllPermissionsById($resource->getOrganizationFolderId());
			}

			return $member;
		} catch (Exception $e) {
			$this->handleException($e, ["id" => $id]);
		}
	}

	public function delete(
		int $id,
		
		bool $skipPermssionsApply = false,
	): ResourceMember {
		try {
			$member = $this->mapper->find($id);
			$resource = $this->resourceService->find($member->getResourceId());

			// emit cancellable event before doing any changes
			$beforeEvent = new BeforeResourceMemberDeletedEvent(
				$member,
				$resource,
				$this->userSession->getUser()?->getUID(),
			);
			$this->eventDispatcher->dispatchTyped($beforeEvent);
			if ($beforeEvent->isCancelled()) {
				throw new ActionCancelled(
					$beforeEvent->getErrorMessage(),
				);
			}

			$this->mapper->delete($member);

			if(!$skipPermssionsApply) {
				$this->organizationFolderService->applyAllPermissionsById($resource->getOrganizationFolderId());
			}

			return $member;
		} catch (Exception $e) {
			$this->handleException($e, ["id" => $id]);
		}
	}

	/**
	 * @return IGroup[]
	 */
	public function findGroupMemberOptions(int $resourceId, string $search = '', ?int $limit = null): array {
		// TODO: wrap search results in principal objects too and compare only one type of object and return GroupPrincipals
		$results = $this->groupManager->search($search, $limit);

		$existingMembers = $this->findAll([
			"resourceId" => $resourceId,
			"principal" => [new PrincipalFilter(PrincipalType::GROUP)],
		]);

		$existingPrincipals = array_map(fn($member): GroupPrincipal => $member->getPrincipal(), $existingMembers);

		return $this->groupDiff($results, $existingPrincipals);
	}

	/**
	 * @return IUser[]
	 */
	public function findUserMemberOptions(int $resourceId, string $search = '', ?int $limit = null): array {
		// TODO: wrap search results in principal objects too and compare only one type of object and return UserPrincipals
		$results = $this->userManager->search($search, $limit);

		$existingMembers = $this->findAll([
			"resourceId" => $resourceId,
			"principal" => [new PrincipalFilter(PrincipalType::USER)],
		]);

		$existingPrincipals = array_map(fn($member): UserPrincipal => $member->getPrincipal(), $existingMembers);

		return $this->userDiff($results, $existingPrincipals);
	}

	/**
	 * @param int $resourceId
	 * @param string $organizationProviderId
	 * @param int $organizationId
	 * 
	 * @return array{0: list<OrganizationRolePrincipal>, 1: array<string, string>} [0] is a list of principals, show as disabled if key in [1] with value as human-readable reason why it is disabled
	 */
	public function findRoleMemberOptions(int $resourceId, string $organizationProviderId, int $organizationId): array {
		$provider = $this->oganizationProviderManager->getOrganizationProvider($organizationProviderId);

		$roles = $provider->getRolesOfOrganization($organizationId);

		$rolePrincipals = $this->principalFactory->buildFromOrganizationRoles($roles);

		/** @var array<string, string> l10n reason string by principal key if disabled */
		$disabledOptions = [];

		$this->disabledleExistingRoleMemberOptions($resourceId, $disabledOptions);

		/** @var array<string, true> */
		$hiddenOptions = [];

		// TODO: allow other apps to filter the list further, for example to hide principals which would be prohibited from being added by the app cancelling the BeforeResourceMemberCreated event
		// Suggested architecture: allow apps to register a ResourceMemberFilter, save those in a stack. Filter should be able decide wether to completely hide or just disable item with a message why

		$filteredRolePrincipals = [];

		foreach($rolePrincipals as $rolePrincipal) {
			if(!($hiddenOptions[$rolePrincipal->getKey()] ?? false)) {
				$filteredRolePrincipals[] = $rolePrincipal;
			}
		}

		return [$filteredRolePrincipals, $disabledOptions];
	}

	/**
	 * @param int $resourceId
	 * @param string $organizationProviderId
	 * 
	 * @psalm-return array{0: array, 1: array<string, string>} [0] is a graph of principals, show as disabled if key in [1] with value as human-readable reason why it is disabled
	 * 
	 * @TODO add organizationId param and depth filter to get only a subgraph, but this is currently not needed by frontend
	 */
	public function findRoleMemberOptionsRecursive(int $resourceId, string $organizationProviderId): array {
		$provider = $this->oganizationProviderManager->getOrganizationProvider($organizationProviderId);

		$graph = $provider->getCombinedGraph();

		/** @var array<string, string> l10n reason string by principal key if disabled */
		$disabledOptions = [];

		$this->disabledleExistingRoleMemberOptions($resourceId, $disabledOptions);

		/** @var array<string, true> */
		$hiddenOptions = [];

		// TODO: allow other apps to filter the list further, for example to hide principals which would be prohibited from being added by the app cancelling the BeforeResourceMemberCreated event
		// Suggested architecture: allow apps to register a ResourceMemberFilter, save those in a stack. Filter should be able decide wether to completely hide or just disable item with a message why

		return [$this->convertAndFilterCombinedGraph($graph['organizations'], $hiddenOptions), $disabledOptions];
	}

	private function disabledleExistingRoleMemberOptions(int $resourceId, array &$disabledOptions) {
		$existingMembers = $this->findAll([
			"resourceId" => $resourceId,
			"principal" => [new PrincipalFilter(PrincipalType::ORGANIZATION_ROLE)],
		]);
		
		$alreadyAddedReason = $this->l10n->t('This organization role has already been added to the resource');

		foreach($existingMembers as $existingMember) {
			$existingPrincipal = $existingMember->getPrincipal();

			$disabledOptions[$existingPrincipal->getKey()] = $alreadyAddedReason;
		}
	}

	/** 
	 * @psalm-param CombinedGraphNode[] $nodes
	 * @param array<string, true> $hiddenOptions
	 * 
	 * @return array
	 */
	private function convertAndFilterCombinedGraph(array $nodes, array $hiddenOptions) {
		$result = [];

		foreach($nodes as $node) {
			$rolePrincipals = [];

			foreach($node['roles'] as $role) {
				$rolePrincipal = $this->principalFactory->buildFromOrganizationRole($role);

				if(!($hiddenOptions[$rolePrincipal->getKey()] ?? false)) {
					$rolePrincipals[] = $rolePrincipal;
				}
			}

			$result[] = [
				"organization" => $node['organization'],
				"rolePrincipals" => $rolePrincipals,
				"subOrganizations" => $this->convertAndFilterCombinedGraph($node['subOrganizations'], $hiddenOptions),
			];
		}

		return $result;
	}
}
