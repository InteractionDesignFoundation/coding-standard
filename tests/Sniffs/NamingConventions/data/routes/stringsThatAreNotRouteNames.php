<?php declare(strict_types=1);

$owner = $user->name;
$label = 'some text';
Route::get('test', 'SomeController')->name($routeName);
$otherLabel = 'other text';
