<?php

namespace App\Services\Implementation;

use App\DTO\Repository\CustomerRepositoryDTO;
use App\DTO\Service\CustomerServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Models\Customer;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use App\Services\Contracts\CustomerServiceInterface;
use App\Validators\CustomerValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class CustomerService implements CustomerServiceInterface
{

    private CustomerRepositoryInterface $customerRepository;
    private CustomerValidator $customerValidator;
    public function __construct(
        CustomerRepositoryInterface $customerRepository, CustomerValidator $customerValidator
    ){
        $this->customerRepository = $customerRepository;
        $this->customerValidator = $customerValidator;
    }

    /**
     * @param CustomerServiceDTO $dtoService
     * @return LengthAwarePaginator
     */
    public function list(CustomerServiceDTO $dtoService): Collection|LengthAwarePaginator
    {
        $this->customerValidator->validate(CrudRules::GET, $dtoService);
        $dtoRepository = CustomerRepositoryDTO::fromArray($dtoService->toArray());
        return $this->customerRepository->getCustomers($dtoRepository);
    }

    /**
     * @param int $id
     * @return Customer
     */
    public function show(int $id): Customer
    {
        return $this->customerRepository->getCustomerById($id);
    }

    /**
     * @param CustomerServiceDTO $dtoService
     * @return Customer
     */
    public function create(CustomerServiceDTO $dtoService): Customer
    {
        $this->customerValidator->validate(CrudRules::CREATE, $dtoService);
        $dtoRepository = CustomerRepositoryDTO::fromArray($dtoService->toArray());
        return $this->customerRepository->create($dtoRepository);
    }

    /**
     * @param CustomerServiceDTO $dtoService
     * @param int $id
     * @return Customer
     */
    public function update(CustomerServiceDTO $dtoService, int $id): Customer
    {
        $this->customerValidator->validate(CrudRules::UPDATE, $dtoService, $id);
        $dtoRepository = CustomerRepositoryDTO::fromArray($dtoService->toUpdateArray());
        return $this->customerRepository->update($dtoRepository, $this->customerRepository->getCustomerById($id));
    }

    /**
     * @param int $id
     * @return void
     */
    public function delete(int $id): void
    {
        $this->customerRepository->delete($this->customerRepository->getCustomerById($id));
    }

    /**
     * @param int $id
     * @return Customer
     * @throws ConflictHttpException
     */
    public function restore(int $id): Customer
    {
        $record = $this->customerRepository->getCustomerByIdWithTrashed($id);

        if (!$record->trashed()) {
            throw new ConflictHttpException("Customer $id is not deleted.");
        }

        if ($record->tenant()->withTrashed()->first()?->trashed()) {
            throw new ConflictHttpException("Tenant of Customer $id is deleted. Restore the tenant first.");
        }

        return $this->customerRepository->restore($record);
    }
}
