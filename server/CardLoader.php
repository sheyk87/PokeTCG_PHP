<?php
// C:\xampp\htdocs\poketcg\server\CardLoader.php
// Cargador e indexador de la base de datos de cartas Pokémon TCG

class CardLoader {
    private static $instance = null;
    private $cards = [];
    private $initialized = false;

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new CardLoader();
            self::$instance->init();
        }
        return self::$instance;
    }

    public function init() {
        if ($this->initialized) return;

        $setsPath = realpath(__DIR__ . '/../Sets/en.json');
        if (!$setsPath || !file_exists($setsPath)) {
            error_log("[CardLoader] Archivo Sets/en.json no encontrado.");
            return;
        }

        $setsData = file_get_contents($setsPath);
        $sets = json_decode($setsData, true);

        if (!is_array($sets)) {
            error_log("[CardLoader] Error al decodificar Sets/en.json.");
            return;
        }

        foreach ($sets as $set) {
            $setId = $set['id'];
            $setName = $set['name'] ?? '';
            $pathsToTry = [
                __DIR__ . "/../Sets/{$setName}/{$setId}.json",
                __DIR__ . "/../cards/en/{$setId}.json",
                __DIR__ . "/../Sets/Base/{$setId}.json",
                __DIR__ . "/../Sets/{$setId}.json"
            ];
            foreach ($pathsToTry as $p) {
                $real = realpath($p);
                if ($real && file_exists($real)) {
                    $content = file_get_contents($real);
                    $cardsArray = json_decode($content, true);
                    if (is_array($cardsArray)) {
                        foreach ($cardsArray as $card) {
                            $card['setId'] = $setId;
                            $this->cards[$card['id']] = $card;
                        }
                    }
                    break;
                }
            }
        }

        $this->initialized = true;
    }

    public function getCardById($cardId) {
        return isset($this->cards[$cardId]) ? $this->cards[$cardId] : null;
    }

    public function getAllCards() {
        return array_values($this->cards);
    }
}
