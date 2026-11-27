<!DOCTYPE html>
<html data-theme="dark">
<head>
    <title>TEST01</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@picocss/pico@2/css/pico.min.css">
    <!-- <link rel="stylesheet" href="css/default.css"> -->
</head>
<body>
    <?php include('menu.html'); ?>

    <!-- Lien pour recharger le tableau avec la fonction reloadNombreRaccordableByCodePostal() -->
    <a class="secondary" href="#nombreRaccordableByCodePostal" onclick="reloadNombreRaccordableByCodePostal(); return false;">
        Rafraîchir les données du tableau
    </a>

    <br>
    <br>
    
    <label for="SelectOption">Faire une recherche par : </label>
    <select id="SelectOption">
        <option value="SelectCP">Code Postal</option>
        <option value="SelectINSEE">Code INSEE</option>
    </select>
    

    <input type="search" id="ChampdeRechercheCP" placeholder="Entrer le code postal" maxlength="5" onkeyup="rechercherParCodePostal()"/>

    <input type="search" id="ChampdeRechercheINSEE" placeholder="Entrer le code INSEE" maxlength="5" onkeyup="rechercherParCodeINSEE()"/>
    <p id="MessageErreurINSEE"></p>

    <div id="nombreRaccordableByCodePostal">
    </div>

    <script src="https://code.jquery.com/jquery-3.3.1.min.js"></script>
    <script>

        function OptiondeRecherche() {
            const OptionChoisie = document.getElementById("SelectOption").value;
            const CP = document.getElementById("ChampdeRechercheCP");
            const INSEE = document.getElementById("ChampdeRechercheINSEE");


            if (OptionChoisie === "SelectCP") {
                    CP.style.display = "";
                    INSEE.style.display = "none";
                    CP.value = "";
                } else {
                    CP.style.display = "none";
                    INSEE.style.display = "";
                    INSEE.value = "";
                }

            document.getElementById("SelectOption").addEventListener("change", OptiondeRecherche);

        }

        let CodePostal = [];

        function buildTable(data, title) {
            let content = document.createElement("div");
            let table_title = document.createElement('h3');
            let table = document.createElement('table');

            table_title.innerHTML = title;
            header = Object.keys(data[0]);
            header_html = ["<tr>"];
            for(let i =0; i < header.length; i++) {
                header_html.push("<th>" + header[i] + "</th>");
            }
            header_html.push("</tr>");
            table.innerHTML += header_html.join('');

            for(let i = 0; i < data.length; i++) {
                let content_html = ["<tr>"];
                for(let j=0; j < header.length; j++) {
                    content_html.push("<td>" + data[i][header[j]] + "</td>");
                }
                content_html.push('</tr>');
                table.innerHTML += content_html.join('');
            }
            return [table_title.outerHTML,table.outerHTML].join('');
            
        }

        function reloadNombreRaccordableByCodePostal() {
            $.ajax({
                method: "POST",
                url: "api/index.php",
                dataType: "json",
                data: {
                    "fonction": "getNombreRaccordableByCodePostal"
                },
                beforeSend: function () {
                    nombreRaccordableByCodePostal.innerHTML = "";
                    nombreRaccordableByCodePostal.innerText = "Chargement des données en cours";
                }
            }).done(function (data) {
                if (data.status == true) {
                    table = buildTable(data.data, "Nombre de raccordable par code postal");
                    nombreRaccordableByCodePostal.innerHTML = table;
                }
                CodePostal = data.data;
            }).fail(function (xhr, textStatus, errorThrown) {
                alert("Une erreur est survenue durant la récupération des données");
            });
        }

        function rechercherParCodePostal() {
            let recherche = document.getElementById("ChampdeRechercheCP").value;
            
            if (recherche === "") {
                reloadNombreRaccordableByCodePostal();
                return;
            }

            $.ajax({
                method: "POST",
                url: "api/index.php",
                dataType: "json",
                data: {
                    "fonction": "getNombreRaccordableByCodePostal"
                },
                beforeSend: function () {
                    nombreRaccordableByCodePostal.innerHTML = "";
                    nombreRaccordableByCodePostal.innerText = "Chargement des données en cours";
                }
            }).done(function (data) {
                if (data.status == true) {
                    let resultat = [];
                    for (let i = 0; i < data.data.length; i++) {
                        if (String(data.data[i].CP).includes(recherche)){
                        resultat.push(data.data[i]);
                        }
                    }

                    if (resultat.length > 0) {
                        nombreRaccordableByCodePostal.innerHTML = buildTable(resultat, "Résultats pour : " + recherche);
                    } else {
                        nombreRaccordableByCodePostal.innerHTML = "<p>Aucun résultat</p>";
                    }
                }
            }).fail(function (xhr, textStatus, errorThrown) {
                alert("Une erreur est survenue durant la récupération des données");
            });
        } 

        function rechercherParCodeINSEE(){
            let recherche = document.getElementById("ChampdeRechercheINSEE").value
            let CodePostalInsee = [];

            if (recherche === "") {
                MessageErreurINSEE.innerText = "";
                reloadNombreRaccordableByCodePostal()
                return;
            }

            if (recherche.length !== 5) {
                MessageErreurINSEE.innerText = "Le code INSEE entré est incorrect.";
                return;
            }

            $.ajax({
                method: "GET",
                url: "https://data.laposte.fr/data-fair/api/v1/datasets/laposte-hexasmal/lines?select=code_commune_insee%2Ccode_postal&size=1000&code_postal_starts=974",
                dataType: "json",
                beforeSend: function () {
                }
            }).done(function (data) {
                for (let i = 0; i < data.results.length; i++){
                    if (String(data.results[i].code_commune_insee) === recherche && !CodePostalInsee.includes(String(data.results[i].code_postal))){
                        CodePostalInsee.push(String(data.results[i].code_postal));
                    }
                }
                if (CodePostalInsee.length > 0){
                    MessageErreurINSEE.innerText = "";
                }
                let nbRaccordable = 0;
                let LignesFiltrees = [];
                for (let i = 0; i < CodePostalInsee.length; i++){
                    for (let j = 0; j < CodePostal.length; j++ ){
                        if (String(CodePostal[j].CP) === CodePostalInsee[i]){
                            nbRaccordable += Number(CodePostal[j].NB_RACCORDABLE);
                            LignesFiltrees.push(CodePostal[j]);
                        }
                    }
                }
                if( CodePostalInsee.length > 0 && LignesFiltrees.length > 0) {
                    nombreRaccordableByCodePostal.innerHTML = buildTable(LignesFiltrees, "Nombre total de raccordable pour le code INSEE " + recherche + " : " + nbRaccordable);
                }

            }).fail(function (xhr, textStatus, errorThrown) {
                alert("Une erreur est survenue durant la récupération des données");
            });
        }


        var nombreRaccordableByCodePostal = document.getElementById("nombreRaccordableByCodePostal");

        $(document).ready(function () {
            reloadNombreRaccordableByCodePostal();
            OptiondeRecherche();
        });

    </script>
</body>
</html>
