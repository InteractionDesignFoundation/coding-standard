<?php declare(strict_types=1);

namespace Test;

use App\Foo;
use App\Foo as Alias;

Foo::createRoute('name');
Alias::createRoute('name');
\App\Foo::createRoute('name');
\Vendor\Foo::createRoute('name');
\App\FooBar::createRoute('name');
Foo::createRoute('name', [], true);
$foo::createRoute('name');
