<?php

namespace App\Services;

/**
 * Servicio de moderación de contenido — RedUT (RF-066).
 *
 * Detecta groserías y lenguaje inapropiado en español mexicano mediante:
 *   1. Normalización: minúsculas, eliminación de acentos, leetspeak, chars repetidos.
 *   2. Tokenización por palabra (evita falsos positivos como "computadora" ≠ "puta").
 *   3. Comparación exacta contra lista prohibida.
 *   4. Prefijos ofensivos inequívocos (raíces sin homónimos inocentes).
 *
 * Comportamiento: devuelve true para BLOQUEAR (el controlador regresa 422).
 */
class ContentFilterService
{
    /**
     * Palabras prohibidas en forma normalizada (sin acentos, sin mayúsculas).
     * Todas las entradas deben estar ya normalizadas igual que lo hace normalize().
     *
     * @var string[]
     */
    private static array $prohibited = [

        // ═══════════════════════════════════════════
        //  INSULTOS Y GROSERÍAS — ESPAÑOL MEXICANO
        // ═══════════════════════════════════════════

        // puta / puto y variantes
        'puta','putas','puto','putos',
        'putada','putadas','putear','puteo',
        'putero','putera','puteros','puteras',
        'putona','puton','putones','putonas',
        'putita','putito','putitas','putitos',
        'putisimo','putisima','putisimos','putisimas',
        'putazo','putazos','putasso',
        'puteria','puterias','putificacion',
        'hdp','hdjp','hjdp','heputa','hdeputa','hdlgp','hldgp',
        'hijoputa','hijoeputa','hideputa','hijadeputa','hodeputa',
        'putamadre','puntamadre',

        // pendejo/a → cubierto por offensiveRoots['pendej']
        // (se listan las más comunes igualmente como respaldo)
        'pendejada','pendejadas','pendejar','pendejismo',

        // idiota
        'idiota','idiotas','idiotez','idioteces',

        // estúpido/a
        'estupido','estupida','estupidos','estupidas',
        'estupidez','estupideces',

        // imbécil
        'imbecil','imbeciles','imbecilidad','imbecilidades',

        // mierda
        'mierda','mierdas','mierdon','mierdona','mierdones','mierdonas',
        'mierdoso','mierdosa','mierdosos','mierdosas','mierdecilla',

        // cabrón/a
        'cabron','cabrona','cabrones','cabronas',
        'cabronada','cabronadas','cabronazo','cabronasos','cabronsazo',

        // verga
        'verga','vergas','vergon','vergona','vergones','vergonas',
        'vergota','vergotas','vergudo','verguda',
        'vergatario','vergataria','vergaiza',
        'vrgn','vrgz','vrg',

        // culo / culero
        'culo','culos','culon','culona','culones','culonas',
        'culero','culera','culeros','culeras',
        'culada','culadas','culear','culiar','culiarse',
        'culiao','culiado','culiada','culiados','culiadas',

        // zorra
        'zorra','zorras','zorron','zorrona','zorrones','zorronas',

        // perra (como insulto)
        'perra','perras',

        // malparido/malnacido
        'malparido','malparida','malparidos','malparidas',
        'malnacido','malnacida','malnacidos','malnacidas',

        // pito (pene en jerga)
        'pito','pitos','pitonazo',

        // mamada / mamón
        'mamada','mamadas','mamon','mamona','mamones','mamonas',
        'mamonada','mamonadas','mamonazo',

        // bastardo/a
        'bastardo','bastarda','bastardos','bastardas',

        // joto (derogatorio)
        'joto','jotos',

        // maricón (derogatorio)
        'maricon','maricona','maricones','maricanas',
        'marica','maricazo',

        // pinche
        'pinche','pinches','pinchi',

        // cagar
        'cago','cagaste','cagate','cagado','cagada',
        'cagados','cagadas','cagon','cagona','cagones','cagonas',

        // cojones
        'cojon','cojones','cojonudo','cojonuda',

        // carajo
        'carajo','carajos','carajada','carajadas',

        // ojete
        'ojete','ojetes',

        // maldito/a
        'maldito','maldita','malditos','malditas',

        // sorete
        'sorete','soretes',

        // piruja
        'piruja','pirujas','pirujo','pirujos',

        // naco/a (clasista)
        'naco','naca','nacos','nacas',

        // retrasado / términos ableistas
        'retrasado','retrasada','retrasados','retrasadas',
        'mogolico','mogolica','mogolicos','mogolicas',
        'mongo','mongolo','mongola','mongolicos',
        'subnormal','subnormales',

        // madriza / golpiza
        'madriza','putiza',

        // chingaquedito / compuestos
        'chingaquedito','chingaquedita',

        // malafacha
        'malafacha','malafache',

        // coger (en México = fornicar; tokenizado, no es falso positivo con "recoger")
        'coger','coges','cogio','cogiste','cogimos','cogieron',
        'cogen','cogiendo','cogerse',

        // follar
        'follar','follate','follarse','follado','follada',
        'follados','folladas','follandose',

        // mecago
        'mecago','mecagoen','mecagoendios',

        // pene / falo
        'pene','penes','falo','falos',

        // masturbación
        'masturbar','masturbarse','masturbe','masturbacion',
        'masturbandose','masturbada',

        // puñeta (normalizado ñ→n)
        'puneta','punetero','punetera',
        'puneteros','puneteras',

        // ═══════════════════════════════════
        //  ESPAÑOL DE ESPAÑA (entendido en MX)
        // ═══════════════════════════════════

        'joder','jodete','jodido','jodida','jodidos','jodidas','joderse',
        'hostia','hostias','hostiazo',
        'gilipollas','gilipollez',
        'capullo','capullos',
        'polla','pollas',
        'cono',          // coño normalizado (ñ→n)

        // ═══════════════════════════════════
        //  INGLÉS (frecuente en redes sociales)
        // ═══════════════════════════════════

        'fuck','fucking','fucker','fuckers','fucked','fucks',
        'motherfucker','motherfuckers','motherfucking',
        'shit','shits','bullshit',
        'asshole','assholes',
        'cunt','cunts',
        'pussy',
        'bitch','bitches',
        'bastard','bastards',
        'dickhead','dickheads','dicks',

        // ═══════════════════════════════════
        //  ABREVIACIONES Y CÓDIGOS VULGARES
        // ═══════════════════════════════════

        'wtf','omfg',
        'chgda',   // chingada abreviado
        'mdq',     // me da que (contextual pero común en ofensas)
    ];

    /**
     * Prefijos ofensivos inequívocos.
     *
     * Un token se marca como inapropiado si EMPIEZA con alguno de estos.
     * Solo se incluyen raíces que NO son inicio de ninguna palabra inocente
     * del español (verificadas contra diccionario).
     *
     * - "ching" → chingada, chingado, chingo, chingon, chingas, chinguen,
     *             chingadera, chingasos, chingaquedito, chingonsazo…
     *             (ninguna palabra inocente empieza con "ching")
     * - "pendej" → pendejo, pendeja, pendejada, pendejar…
     *              (ninguna palabra inocente empieza con "pendej")
     *
     * @var string[]
     */
    private static array $offensiveRoots = [
        'ching',   // chingada, chingado, chingo, chingon, chingadera, etc.
        'pendej',  // pendejo, pendeja, pendejada, etc.
    ];

    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Normaliza el texto para comparación uniforme:
     *   • Minúsculas
     *   • Elimina acentos y diéresis (á→a, é→e, í→i, ó→o, ú→u, ü→u)
     *   • ñ → n
     *   • Leetspeak: 4→a, @→a, 3→e, 1/!→i, 0→o, $→s, 5→s
     *   • Colapsa 3+ chars repetidos seguidos a 2 (putttta → putta)
     *
     * @param  string $text
     * @return string Texto normalizado
     */
    public static function normalize(string $text): string
    {
        // 1. Minúsculas con soporte UTF-8
        $text = mb_strtolower($text, 'UTF-8');

        // 2. Quitar acentos, diéresis y ñ
        $text = str_replace(
            ['á','é','í','ó','ú','ü','à','è','ì','ò','ù',
             'â','ê','î','ô','û','ä','ë','ï','ö','ñ'],
            ['a','e','i','o','u','u','a','e','i','o','u',
             'a','e','i','o','u','a','e','i','o','n'],
            $text
        );

        // 3. Leetspeak (sustituciones típicas para evadir filtros)
        $text = strtr($text, [
            '4' => 'a',
            '@' => 'a',
            '3' => 'e',
            '1' => 'i',
            '!' => 'i',
            '0' => 'o',
            '$' => 's',
            '5' => 's',
        ]);

        // 4. Colapsar 3+ chars repetidos a 2 (verrrga → verrga)
        $text = preg_replace('/(.)\1{2,}/', '$1$1', $text);

        return $text;
    }

    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Determina si el texto contiene contenido inapropiado.
     *
     * @param  string|null $text
     * @return bool  true = contiene lenguaje inapropiado → BLOQUEAR
     */
    public static function containsInappropriateContent(?string $text): bool
    {
        if (empty(trim((string) $text))) {
            return false;
        }

        $normalized = self::normalize($text);

        // Tokenizar: dividir por cualquier carácter que NO sea letra o dígito.
        // Esto garantiza que "recoger" no haga coincidir "coger",
        // ni "computadora" haga coincidir "puta", etc.
        $tokens = preg_split('/[^a-z0-9]+/', $normalized, -1, PREG_SPLIT_NO_EMPTY);

        foreach ($tokens as $token) {
            // — Coincidencia exacta contra lista prohibida —
            if (in_array($token, self::$prohibited, true)) {
                return true;
            }

            // — Prefijos ofensivos inequívocos —
            foreach (self::$offensiveRoots as $root) {
                if (str_starts_with($token, $root)) {
                    return true;
                }
            }
        }

        return false;
    }
}
