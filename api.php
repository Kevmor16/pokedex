<?php
require_once 'vendor/autoload.php';

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

class PokemonAPI
{
    private $client;
    private $baseUrl = 'https://pokeapi.co/api/v2';

    public function __construct()
    {
        $this->client = new Client([
            'base_uri' => $this->baseUrl,
            'timeout' => 10
        ]);
    }

    public function getPokemon($nameOrId)
    {
        try {
            $response = $this->client->request('GET', "/pokemon/{$nameOrId}");
            $data = json_decode($response->getBody(), true);

            // Format the Pokemon data
            $pokemon = [
                'id' => $data['id'],
                'name' => $data['name'],
                'height' => $data['height'],
                'weight' => $data['weight'],
                'types' => $data['types'],
                'image' => $data['sprites']['other']['official-artwork']['front_default'] ?? $data['sprites']['front_default'],
                'abilities' => array_map(function($ability) {
                    return [
                        'name' => $ability['ability']['name'],
                        'url' => $ability['ability']['url']
                    ];
                }, $data['abilities']),
                'stats' => array_map(function($stat) {
                    return [
                        'name' => $stat['stat']['name'],
                        'value' => $stat['base_stat']
                    ];
                }, $data['stats'])
            ];

            return $pokemon;
        } catch (RequestException $e) {
            if ($e->getResponse() && $e->getResponse()->getStatusCode() === 404) {
                return ['error' => 'Pokemon not found'];
            }
            
            return ['error' => 'Error fetching Pokemon data: ' . $e->getMessage()];
        }
    }

    public function getPokemonList($limit = 20, $offset = 0)
    {
        try {
            $response = $this->client->request('GET', "/pokemon?limit={$limit}&offset={$offset}");
            $data = json_decode($response->getBody(), true);

            $pokemonList = [];
            foreach ($data['results'] as $result) {
                // Extract the ID from the URL since it's not directly provided
                $id = $this->extractIdFromUrl($result['url']);
                
                $pokemonList[] = [
                    'id' => $id,
                    'name' => $result['name'],
                    'url' => $result['url']
                ];
            }

            // Now fetch the detailed information for each Pokemon
            $detailedPokemonList = [];
            foreach ($pokemonList as $pokemon) {
                $detailedPokemon = $this->getPokemon($pokemon['name']);
                if (!isset($detailedPokemon['error'])) {
                    $detailedPokemonList[] = $detailedPokemon;
                }
            }

            return $detailedPokemonList;
        } catch (RequestException $e) {
            return ['error' => 'Error fetching Pokemon list: ' . $e->getMessage()];
        }
    }

    private function extractIdFromUrl($url)
    {
        $parts = explode('/', rtrim($url, '/'));
        return end($parts);
    }
}

// Handle API requests
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$api = new PokemonAPI();

// Get parameters from query string
$name = $_GET['name'] ?? null;
$limit = (int) ($_GET['limit'] ?? 20);
$offset = (int) ($_GET['offset'] ?? 0);

if ($name) {
    // Search for a specific Pokemon
    echo json_encode($api->getPokemon($name));
} elseif (isset($_GET['limit']) || isset($_GET['offset'])) {
    // Get a list of Pokemon
    echo json_encode($api->getPokemonList($limit, $offset));
} else {
    // Default: get first 20 Pokemon
    echo json_encode($api->getPokemonList(20, 0));
}