<?php
/** @var array<string,mixed> $view */
$viewObj = new \Bookowl\Demo\Http\View(dirname(__DIR__));
$slot = $view['slot'] ?? $viewObj->render('components.home-content', $view);
require __DIR__ . '/../layouts/app.php';
