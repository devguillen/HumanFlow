<?php

namespace App\Repositories\Eloquent;

use App\Repositories\Contracts\RepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

abstract class BaseRepository implements RepositoryInterface
{
    protected Model $model;
    protected array $with = [];
    protected array $withCount = [];

    public function __construct(Model $model)
    {
        $this->model = $model;
    }

    public function all(array $columns = ['*']): Collection
    {
        return $this->query()->get($columns);
    }

    public function paginate(int $perPage = 15, array $columns = ['*']): LengthAwarePaginator
    {
        return $this->query()->paginate($perPage, $columns);
    }

    public function find(int|string $id, array $columns = ['*']): ?Model
    {
        return $this->query()->find($id, $columns);
    }

    public function findOrFail(int|string $id): Model
    {
        return $this->query()->findOrFail($id);
    }

    public function create(array $data): Model
    {
        return $this->model->create($data);
    }

    public function update(int|string $id, array $data): bool
    {
        return $this->findOrFail($id)->update($data);
    }

    public function delete(int|string $id): bool
    {
        return $this->findOrFail($id)->delete();
    }

    public function with(array $relations): static
    {
        $this->with = array_merge($this->with, $relations);
        return $this;
    }

    public function withCount(array $relations): static
    {
        $this->withCount = array_merge($this->withCount, $relations);
        return $this;
    }

    protected function query()
    {
        $query = $this->model->newQuery();
        if ($this->with) {
            $query->with($this->with);
        }
        if ($this->withCount) {
            $query->withCount($this->withCount);
        }
        return $query;
    }

    protected function resetModifiers(): void
    {
        $this->with = [];
        $this->withCount = [];
    }
}
