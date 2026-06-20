<?php

use App\Rules\ValidCpf;
use Illuminate\Support\Facades\Validator;

it('accepts a valid CPF', function () {
    $rule      = new ValidCpf();
    $failures  = [];
    $rule->validate('cpf', '529.982.247-25', function ($msg) use (&$failures) {
        $failures[] = $msg;
    });
    expect($failures)->toBeEmpty();
});

it('rejects an invalid CPF', function () {
    $rule     = new ValidCpf();
    $failures = [];
    $rule->validate('cpf', '000.000.000-00', function ($msg) use (&$failures) {
        $failures[] = $msg;
    });
    expect($failures)->not->toBeEmpty();
});

it('rejects a CPF with all same digits', function () {
    $rule     = new ValidCpf();
    $failures = [];
    $rule->validate('cpf', '111.111.111-11', function ($msg) use (&$failures) {
        $failures[] = $msg;
    });
    expect($failures)->not->toBeEmpty();
});
