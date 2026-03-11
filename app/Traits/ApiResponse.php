<?php

namespace App\Traits;

trait ApiResponse
{
    /**
     * Réponse de succès
     */
    protected function successResponse($data = null, $message = 'Succès', $code = 200)
    {
        return response()->json([
            'status' => 'success',
            'message' => $message,
            'data' => $data
        ], $code);
    }

    /**
     * Réponse d'erreur
     */
    protected function errorResponse($message = 'Erreur', $code = 400, $errors = null)
    {
        $response = [
            'status' => 'error',
            'message' => $message,
        ];

        if ($errors) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $code);
    }

    /**
     * Réponse non autorisée
     */
    protected function unauthorizedResponse($message = 'Non autorisé')
    {
        return $this->errorResponse($message, 401);
    }

    /**
     * Réponse accès interdit
     */
    protected function forbiddenResponse($message = 'Accès interdit')
    {
        return $this->errorResponse($message, 403);
    }

    /**
     * Réponse ressource non trouvée
     */
    protected function notFoundResponse($message = 'Ressource non trouvée')
    {
        return $this->errorResponse($message, 404);
    }
}