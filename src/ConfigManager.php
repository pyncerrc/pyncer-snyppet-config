<?php
namespace Pyncer\Snyppet\Config;

use Pyncer\Snyppet\Config\Table\Config\ConfigMapper;
use Pyncer\Snyppet\Config\Table\Config\ConfigModel;
use Pyncer\Snyppet\Config\Table\Config\ConfigValidator;
use Pyncer\Database\ConnectionInterface;
use Pyncer\Snyppet\Utility\Data\AbstractDataManager;
use Pyncer\Snyppet\Utility\Data\PreloadInterface;
use Pyncer\Snyppet\Utility\Data\PreloadTrait;
use Pyncer\Utility\Params;

class ConfigManager extends AbstractDataManager implements PreloadInterface
{
    use PreloadTrait;

    public function __construct(
        protected ConnectionInterface $connection
    ) {}

    public function preload(): static
    {
        $mapper = new ConfigMapper($this->connection);
        $result = $mapper->selectAllPreloaded();

        foreach ($result as $configModel) {
            $this->set($configModel->getKey(), $configModel->getValue());
            $this->preload[$configModel->getKey()] = true;
        }

        return $this;
    }

    public function load(string ...$keys): static
    {
        $configMapper = new ConfigMapper($this->connection);
        $result = $configMapper->selectAllByKeys($keys);

        foreach ($result as $configModel) {
            $this->set($configModel->getKey(), $configModel->getValue());
            $this->setPreload($configModel->getKey(), $configModel->getPreload());
        }

        return $this;
    }

    public function validate(string ...$keys): array
    {
        $errors = [];

        foreach ($keys as $key) {
            $value = $this->getString($key, null);

            if ($value === null) {
                continue;
            }

            $preload = $this->getPreload($key);

            $validator = new ConfigValidator($connection);
            [$data, $itemErrors] = $validator->validateData([
                'key' => $key,
                'value' => $value,
                'preload' => $preload,
            ]);

            if ($itemErrors) {
                $errors[$key] = $itemErrors;
            }
        }

        return $errors;
    }

    public function save(string ...$keys): static
    {
        $valueMapper = new ConfigMapper($this->connection);

        foreach ($keys as $key) {
            $valueModel = $valueMapper->selectByKey($this->userId, $key);

            $value = $this->getString($key, null);

            if ($value === null) {
                if ($valueModel) {
                    $valueMapper->delete($valueModel);
                }

                continue;
            }

            if (!$valueModel) {
                $valueModel = new ConfigModel();
                $valueModel->setUserId($this->userId);
                $valueModel->setKey($key);
            }

            $valueModel->setValue($value);

            $valueModel->setPreload($this->getPreload($key));

            $valueMapper->replace($valueModel);
        }

        return $this;
    }
}
