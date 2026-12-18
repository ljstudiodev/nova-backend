<?php

namespace App\Repositories\Implementation;

use App\DTO\Repository\CustomerRepositoryDTO;
use App\Models\Customer;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class CustomerRepository implements CustomerRepositoryInterface
{
    private Customer $customerModel;
    private const RELATIONS = ['country', 'tenant'];
    public function __construct(Customer $customer){
        $this->customerModel = $customer;
    }

    /**
     * @param CustomerRepositoryDTO $dto
     * @return Customer
     */
    public function create(CustomerRepositoryDTO $dto): Customer
    {
        return $this->customerModel->create($dto->toArray())->load(self::RELATIONS);
    }

    /**
     * @param CustomerRepositoryDTO $dto
     * @return LengthAwarePaginator
     */
    public function getCustomers(CustomerRepositoryDTO $dto): LengthAwarePaginator|Collection
    {
        $query = $this->customerModel
            ->with(self::RELATIONS)
            ->when($dto->tenant_id, function($query) use($dto) {
                if (is_array($dto->tenant_id)) {
                    $query->whereIn('tenant_id', $dto->tenant_id);
                } else {
                    $query->where('tenant_id', $dto->tenant_id);
                }
            })
            ->when($dto->company_alias, function($query) use($dto) {
                $query->where('company_alias', 'LIKE', "%$dto->company_alias%");
            })
            ->when($dto->company_name, function($query) use($dto) {
                $query->where('company_name', 'LIKE', "%$dto->company_name%");
            })
            ->when($dto->company_doc, function($query) use($dto) {
                $query->where('company_doc', 'LIKE', "%$dto->company_doc%");
            })
            ->when($dto->phone, function($query) use($dto) {
                $query->where('phone', 'LIKE', "%$dto->phone%");
            })
            ->when($dto->site, function($query) use($dto) {
                $query->where('site', 'LIKE', "%$dto->site%");
            })
            ->when($dto->country_id, function($query) use($dto) {
                if (is_array($dto->country_id)) {
                    $query->whereIn('country_id', $dto->country_id);
                } else {
                    $query->where('country_id', $dto->country_id);
                }
            })
            ->when($dto->state, function($query) use($dto) {
                $query->where('state', 'LIKE', "%$dto->state%");
            })
            ->when($dto->city, function($query) use($dto) {
                $query->where('city', 'LIKE', "%$dto->city%");
            })
            ->when($dto->zipcode, function($query) use($dto) {
                $query->where('zipcode', 'LIKE', "%$dto->zipcode%");
            })
            ->when($dto->address, function($query) use($dto) {
                $query->where('address', 'LIKE', "%$dto->address%");
            })
            ->when($dto->created_at, function ($query) use ($dto){
                $query->whereBetween('created_at', $dto->created_at);
            })
            ->when($dto->updated_at, function ($query) use ($dto){
                $query->whereBetween('updated_at', $dto->updated_at);
            })
            ->orderBy($dto->orderColumn ?? 'id', $dto->orderDirection->value ?? 'ASC');

        return $dto->perPage == 'all'
            ? $query->get()
            : $query->paginate($dto->perPage ?? 10);
    }

    /**
     * @param int $id
     * @return Customer|null
     */
    public function getCustomerById(int $id): Customer
    {
        return $this->customerModel->with(self::RELATIONS)->findOrFail($id);
    }

    /**
     * @param CustomerRepositoryDTO $dto
     * @param Customer $customer
     * @return Customer
     */
    public function update(CustomerRepositoryDTO $dto, Customer $customer): Customer{
        foreach ($dto->toUpdateArray() as $dbColumn => $dbValue) {
            $customer->{$dbColumn} = $dbValue;
        }
        $customer->save();
        return $customer->load(self::RELATIONS);
    }

    /**
     * @param Customer $customer
     * @return void
     */
    public function delete(Customer $customer): void{
        $customer->delete();
    }

    /**
     * @param int $id
     * @return Customer
     */
    public function getCustomerByIdWithTrashed(int $id): Customer
    {
        return $this->customerModel->withTrashed()->findOrFail($id);
    }

    /**
     * @param Customer $record
     * @return Customer
     */
    public function restore(Customer $record): Customer
    {
        $record->restore();

        return $this->getCustomerById($record->id);
    }
}
