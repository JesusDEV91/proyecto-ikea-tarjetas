<?php
require 'vendor/autoload.php';


$loader = new \Twig\Loader\FilesystemLoader(__DIR__ . '/templates');
$twig = new \Twig\Environment($loader);

try {
  
    $client = new \MongoDB\Client("mongodb://admin:password123@mongodb:27017");
    $collection = $client->tags->tag_stats;

  
    $search = isset($_GET['q']) ? $_GET['q'] : '';
    $porPagina = 10;
    $paginaActual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
    if ($paginaActual < 1) $paginaActual = 1;
    $saltar = ($paginaActual - 1) * $porPagina;

   
    $filter = [];
    if (!empty($search)) {
        $filter = [
            '$or' => [
                ['tagid' => ['$regex' => $search, '$options' => 'i']],
                ['articles.articleName' => ['$regex' => $search, '$options' => 'i']],
                ['articles.hfb' => ['$regex' => $search, '$options' => 'i']]
            ]
        ];
    }

    
    $totalEtiquetas = $collection->countDocuments($filter);
    $totalPaginas = ceil($totalEtiquetas / $porPagina);

    
    $cursor = $collection->find($filter, [
        'limit' => $porPagina,
        'skip'  => $saltar,
        'sort'  => [
            'connection' => -1, 
            'rssi'       => -1  
        ]
    ]);

    $tags = iterator_to_array($cursor);

  
    echo $twig->render('dashboard.html.twig', [
        'tags'           => $tags,
        'paginaActual'   => $paginaActual,
        'totalPaginas'   => $totalPaginas,
        'totalEtiquetas' => $totalEtiquetas,
        'search'         => $search,
        'last_update'    => date('H:i:s')
    ]);

} catch (Exception $e) {
    echo "<h1 style='color:red'>Error de Sistema:</h1>" . $e->getMessage();
}