---
id: e93e76ba-416c-4b1c-9537-94145ee8a3ff
blueprint: legal
title: 'Politique de confidentialité'
template: legal
content:
  -
    type: paragraph
    attrs:
      textAlign: left
    content:
      -
        type: text
        text: 'Dernière mise à jour : [date de mise en ligne]'
        marks:
          -
            type: italic
  -
    type: paragraph
    attrs:
      textAlign: left
    content:
      -
        type: text
        text: "L'association {{ association:nom }} attache une grande importance à la protection de vos données personnelles. Cette page explique quelles données sont collectées sur ce site, pourquoi, et quels sont vos droits."
  -
    type: heading
    attrs:
      level: 2
      textAlign: left
    content:
      -
        type: text
        text: 'Responsable du traitement'
  -
    type: paragraph
    attrs:
      textAlign: left
    content:
      -
        type: text
        text: |-
          {{ association:nom }}, {{ association:adresse }}, représentée par {{ association:responsable_publication }}, {{ association:responsable_qualite }}.
          Contact : {{ association:email }}
  -
    type: heading
    attrs:
      level: 2
      textAlign: left
    content:
      -
        type: text
        text: 'Données collectées'
  -
    type: paragraph
    attrs:
      textAlign: left
    content:
      -
        type: text
        text: 'Le site ne collecte des données personnelles que lorsque vous utilisez le '
      -
        type: text
        text: 'formulaire de contact'
        marks:
          -
            type: bold
      -
        type: text
        text: ' :'
  -
    type: bulletList
    content:
      -
        type: listItem
        content:
          -
            type: paragraph
            attrs:
              textAlign: left
            content:
              -
                type: text
                text: 'nom ;'
      -
        type: listItem
        content:
          -
            type: paragraph
            attrs:
              textAlign: left
            content:
              -
                type: text
                text: 'adresse e-mail ;'
      -
        type: listItem
        content:
          -
            type: paragraph
            attrs:
              textAlign: left
            content:
              -
                type: text
                text: 'objet et contenu de votre message.'
  -
    type: paragraph
    attrs:
      textAlign: left
    content:
      -
        type: text
        text: 'Ces données servent uniquement à répondre à votre demande. Elles ne sont ni vendues, ni cédées, ni utilisées à des fins commerciales.'
  -
    type: paragraph
    attrs:
      textAlign: left
    content:
      -
        type: text
        text: 'Important :'
        marks:
          -
            type: bold
      -
        type: text
        text: " merci de ne pas indiquer d'informations médicales détaillées dans le formulaire de contact. Si votre demande concerne votre situation de santé, l'association reviendra vers vous pour échanger de façon plus adaptée."
  -
    type: heading
    attrs:
      level: 2
      textAlign: left
    content:
      -
        type: text
        text: 'Base légale'
  -
    type: paragraph
    attrs:
      textAlign: left
    content:
      -
        type: text
        text: "Le traitement repose sur votre consentement, exprimé en cochant la case prévue à cet effet avant l'envoi du formulaire."
  -
    type: heading
    attrs:
      level: 2
      textAlign: left
    content:
      -
        type: text
        text: Destinataires
  -
    type: paragraph
    attrs:
      textAlign: left
    content:
      -
        type: text
        text: "Seuls les membres de l'association chargés de répondre aux messages ont accès à vos données."
  -
    type: heading
    attrs:
      level: 2
      textAlign: left
    content:
      -
        type: text
        text: 'Durée de conservation'
  -
    type: paragraph
    attrs:
      textAlign: left
    content:
      -
        type: text
        text: 'Les messages reçus via le formulaire sont conservés [12 mois] à compter du dernier échange, puis supprimés.'
  -
    type: heading
    attrs:
      level: 2
      textAlign: left
    content:
      -
        type: text
        text: "Cookies et mesure d'audience"
  -
    type: paragraph
    attrs:
      textAlign: left
    content:
      -
        type: text
        text: "Ce site n'utilise "
      -
        type: text
        text: "aucun cookie publicitaire ni outil de suivi ou de mesure d'audience tiers"
        marks:
          -
            type: bold
      -
        type: text
        text: |-
          .
          Seuls des cookies strictement nécessaires au fonctionnement technique du site (sécurité des formulaires, session) peuvent être déposés. Ils sont exemptés de consentement et ne servent pas à vous suivre.
  -
    type: paragraph
    attrs:
      textAlign: left
    content:
      -
        type: text
        text: 'Les vidéos intégrées (YouTube, Vimeo) ne sont chargées que si vous cliquez dessus. Ces plateformes peuvent alors déposer leurs propres cookies, selon leurs conditions.'
  -
    type: heading
    attrs:
      level: 2
      textAlign: left
    content:
      -
        type: text
        text: 'Journaux techniques'
  -
    type: paragraph
    attrs:
      textAlign: left
    content:
      -
        type: text
        text: 'Comme tout site internet, le serveur enregistre des journaux techniques (adresse IP, date, page consultée) à des fins de sécurité. Ils sont conservés [12 mois maximum].'
  -
    type: heading
    attrs:
      level: 2
      textAlign: left
    content:
      -
        type: text
        text: 'Hébergement des données'
  -
    type: paragraph
    attrs:
      textAlign: left
    content:
      -
        type: text
        text: 'Les données sont hébergées par {{ association:hebergeur_nom }}, {{ association:hebergeur_localisation }}.'
  -
    type: heading
    attrs:
      level: 2
      textAlign: left
    content:
      -
        type: text
        text: 'Vos droits'
  -
    type: paragraph
    attrs:
      textAlign: left
    content:
      -
        type: text
        text: "Conformément au Règlement général sur la protection des données (RGPD) et à la loi Informatique et Libertés, vous disposez d'un droit d'accès, de rectification, d'effacement, d'opposition, de limitation du traitement et de portabilité de vos données, ainsi que du droit de retirer votre consentement à tout moment."
  -
    type: paragraph
    attrs:
      textAlign: left
    content:
      -
        type: text
        text: 'Pour exercer ces droits, écrivez à {{ association:email }}.'
  -
    type: paragraph
    attrs:
      textAlign: left
    content:
      -
        type: text
        text: 'Si vous estimez, après nous avoir contactés, que vos droits ne sont pas respectés, vous pouvez adresser une réclamation à la CNIL (www.cnil.fr).'
---
