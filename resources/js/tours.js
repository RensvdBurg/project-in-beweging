/*
 * De stappen per rondleiding. De namen staan ook in app/Support/Tours.php.
 * target = data-tour="…" in de Blade-view; zonder target komt de uitleg midden in beeld.
 * Staat het element niet op de pagina (bijv. nog geen activiteiten), dan vervalt de stap.
 */
export const tours = {
  home: [
    {
      title: 'Welkom bij UpMove!',
      description: 'Leuk dat je er bent. We laten je kort zien hoe alles werkt. Overslaan kan altijd met het kruisje.',
    },
    {
      target: 'home-xp',
      title: 'Jouw XP',
      description: 'Met elke voltooide opdracht verdien je XP. Hier zie je je totaal.',
    },
    {
      target: 'home-activiteiten',
      title: 'Deel je eigen activiteit',
      description: 'Zelf gewandeld, gefietst of gesport? Voeg het hier toe.',
    },
    {
      target: 'home-melding',
      title: 'Tijd om te bewegen',
      description: 'Deze melding herinnert je eraan om op te staan. Klaar? Tik op het vinkje, dan komt hij later terug.',
    },
    {
      target: 'home-opdracht',
      title: 'Je opdracht van nu',
      description: 'Hier staat wat je gaat doen, hoe moeilijk het is en hoeveel XP je ermee verdient.',
    },
    {
      target: 'home-voltooien',
      title: 'Uitleg en voltooien',
      description: 'Bij "Wat is dit?" lees je de uitleg. Opdracht gedaan? Tik op "Voltooien" en je krijgt je XP.',
    },
    {
      target: 'home-timer',
      title: 'Volgende opdracht',
      description: 'Elke 90 minuten krijg je een nieuwe opdracht. Hier zie je hoelang het nog duurt.',
    },
    {
      target: 'home-wisselen',
      title: 'Liever iets anders?',
      description: 'Met deze knop wissel je direct van opdracht. Dat kan 2 keer per dag.',
    },
    {
      target: 'home-community',
      title: 'Samen in beweging',
      description: 'Hieronder zie je wat anderen hebben gedaan. Je kunt hun activiteiten liken en erop reageren.',
    },
    {
      target: 'navigatie',
      title: 'Navigatie',
      description: 'Hiermee ga je naar Home, Ranglijst, Leren, Statistieken en Instellingen. Op elke nieuwe pagina krijg je een korte uitleg.',
    },
  ],

  ranglijst: [
    {
      target: 'ranglijst-podium',
      title: 'De top drie',
      description: 'Op het podium staan de gebruikers met de meeste XP. Tik op iemand om het profiel te bekijken.',
    },
    {
      target: 'ranglijst-top10',
      title: 'Top 10',
      description: 'Hieronder staan de plekken 4 tot en met 10.',
    },
    {
      target: 'ranglijst-positie',
      title: 'Jouw positie',
      description: 'Sta je nog niet in de top 10? Dan zie je hier op welke plek je staat.',
    },
    {
      target: 'ranglijst-vrienden',
      title: 'Ranglijst van vrienden',
      description: 'Kies Vrienden om alleen jou en je vrienden te zien. Via de vriendenpagina kun je mensen toevoegen.',
    },
  ],

  leren: [
    {
      target: 'leren-zoeken',
      title: 'Zoek een challenge',
      description: 'Zoek op naam, uitleg of moeilijkheid, bijvoorbeeld "Beginner".',
    },
    {
      target: 'leren-challenge',
      title: 'Alle challenges',
      description: 'Op elke kaart zie je de moeilijkheid, de kcal en de XP. Tik erop voor de uitleg.',
    },
  ],

  challenge: [
    {
      target: 'challenge-kenmerken',
      title: 'In het kort',
      description: 'De moeilijkheid, hoeveel kcal je ongeveer verbrandt en hoeveel XP de challenge oplevert.',
    },
    {
      target: 'challenge-uitleg',
      title: 'Zo doe je het',
      description: 'Hieronder lees je de uitleg van deze challenge.',
    },
    {
      target: 'challenge-terug',
      title: 'Terug',
      description: 'Hiermee ga je terug naar waar je vandaan kwam.',
    },
  ],

  activiteiten: [
    {
      target: 'activiteiten-titel',
      title: 'Deel wat je hebt gedaan',
      description: 'Geef je activiteit een titel en vertel daaronder wat je hebt gedaan.',
    },
    {
      target: 'activiteiten-afbeelding',
      title: 'Voeg een foto toe',
      description: 'Een foto is leuk, maar hoeft niet.',
    },
    {
      target: 'activiteiten-opslaan',
      title: 'Opslaan',
      description: 'Na het opslaan is je activiteit zichtbaar voor iedereen op UpMove.',
    },
    {
      target: 'activiteiten-mijn',
      title: 'Mijn activiteiten',
      description: 'Hieronder staan je laatste vijf activiteiten.',
    },
  ],

  'alle-activiteiten': [
    {
      target: 'alle-aantal',
      title: 'Al je activiteiten',
      description: 'Hier staat alles wat je hebt gedeeld, met afbeelding en volledige beschrijving.',
    },
    {
      target: 'paginering',
      title: 'Meer bekijken',
      description: 'Er staan vijf activiteiten op een pagina. Blader hier verder.',
    },
  ],

  community: [
    {
      target: 'community-aantal',
      title: 'Activiteiten van iedereen',
      description: 'Hier zie je alles wat de UpMove-community heeft gedeeld.',
    },
    {
      target: 'kaart-acties',
      title: 'Liken en reageren',
      description: 'Tik op het hartje om te liken, of op het tekstballonnetje om reacties te lezen en te plaatsen.',
    },
    {
      target: 'kaart-naam',
      title: 'Bekijk het profiel',
      description: 'Tik op een naam om het profiel van die persoon te openen.',
    },
    {
      target: 'paginering',
      title: 'Meer bekijken',
      description: 'Er staan vijf activiteiten op een pagina. Blader hier verder.',
    },
  ],

  statistieken: [
    {
      target: 'statistieken-samenvatting',
      title: 'Jouw voortgang',
      description: 'Hier komen je dagelijks gemiddelde en je langste reeks te staan.',
    },
    {
      target: 'statistieken-week',
      title: 'Je week',
      description: 'Hier komt een overzicht van je bewegingsminuten per week.',
    },
    {
      target: 'statistieken-badges',
      title: 'Badges',
      description: 'Hieronder komen de badges die je hebt behaald en die je nog kunt behalen.',
    },
  ],

  profiel: [
    {
      target: 'profiel-cijfers',
      title: 'XP en rang',
      description: 'Het totaal aan XP en de plek op de ranglijst.',
    },
    {
      target: 'profiel-vriend',
      title: 'Vrienden worden',
      description: 'Hiermee stuur of beheer je een vriendschapsverzoek. Vrienden zie je terug in je vriendenranglijst.',
    },
    {
      target: 'profiel-activiteiten',
      title: 'Gedeelde activiteiten',
      description: 'Hieronder staan de activiteiten die op dit profiel zijn gedeeld.',
    },
  ],

  vrienden: [
    {
      target: 'vrienden-zoeken',
      title: 'Vrienden zoeken',
      description: 'Zoek op naam of gebruikersnaam (minimaal 2 tekens) en stuur een verzoek.',
    },
    {
      target: 'vrienden-verzoeken',
      title: 'Vriendschapsverzoeken',
      description: 'Deze mensen willen vrienden met je worden. Accepteer of weiger het verzoek.',
    },
    {
      target: 'vrienden-lijst',
      title: 'Mijn vrienden',
      description: 'Hieronder staan je vrienden. Tik op een naam om het profiel te bekijken.',
    },
  ],

  instellingen: [
    {
      target: 'instellingen-account',
      title: 'Je account',
      description: 'Pas hier je gegevens en wachtwoord aan, of log uit.',
    },
    {
      target: 'instellingen-frequentie',
      title: 'Hoe vaak een pauze?',
      description: 'Kies om de hoeveel minuten je aan een beweegpauze herinnerd wilt worden.',
    },
    {
      target: 'instellingen-werk',
      title: 'Werk of school',
      description: 'Zet dit aan als je alleen meldingen wilt op je werk- of schooldagen. De tijden stel je hieronder per dag in.',
    },
    {
      target: 'instellingen-donker',
      title: 'Donkere modus',
      description: 'Liever een donker scherm? Wijzigingen worden automatisch opgeslagen.',
    },
  ],

  account: [
    {
      target: 'account-over-mij',
      title: 'Over mij',
      description: 'Vertel hieronder iets over jezelf. Andere gebruikers zien dit op je profiel.',
    },
    {
      target: 'account-profiel',
      title: 'Je gegevens',
      description: 'Hieronder wijzig je je naam, gebruikersnaam en e-mailadres.',
    },
    {
      target: 'account-wachtwoord',
      title: 'Wachtwoord wijzigen',
      description: 'Klap dit open om een nieuw wachtwoord te kiezen.',
    },
    {
      target: 'account-acties',
      title: 'Uitloggen of verwijderen',
      description: 'Hier log je uit of verwijder je je account. Voor verwijderen vragen we altijd eerst een bevestiging.',
    },
  ],
};
