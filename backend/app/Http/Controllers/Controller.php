<?php

namespace App\Http\Controllers;

/**
 * @OA\Info(
 *   title="Labzz Chat API",
 *   version="1.0.0",
 *   description="Real-time chat system REST API",
 *   @OA\Contact(email="dev@labzz.com")
 * )
 * @OA\SecurityScheme(
 *   securityScheme="sanctum",
 *   type="http",
 *   scheme="bearer",
 *   bearerFormat="JWT"
 * )
 * @OA\Server(url="http://localhost:8000", description="Development")
 */
abstract class Controller {}
