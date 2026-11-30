<?php

namespace App\Domains\Cat\Requests\Api;

use App\Domains\Cat\Requests\StoreCatRequest as BaseStoreCatRequest;

/**
 * PUT-обновление использует те же правила, что и создание кошки.
 */
final class UpdateCatRequest extends BaseStoreCatRequest {}
