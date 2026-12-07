---
id: d6500578-8d8b-404f-8cf4-f43c759f45c6
blueprint: legal
title: 'Mentions légales'
template: legal
content:
  -
    type: heading
    attrs:
      level: 2
      textAlign: left
    content:
      -
        type: text
        text: 'Éditeur du site'
  -
    type: paragraph
    attrs:
      textAlign: left
    content:
      -
        type: text
        text: 'Le site '
      -
        type: text
        text: actioncovidlong.fr
        marks:
          -
            type: bold
      -
        type: text
        text: " est édité par l'association "
      -
        type: text
        text: '{{ association:nom }} (ACL)'
        marks:
          -
            type: bold
      -
        type: text
        text: ', association régie par la loi du 1er juillet 1901.'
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
                text: 'Siège social : {{ association:adresse }}'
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
                text: 'Numéro RNA : {{ association:rna }}'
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
                text: 'Numéro SIREN (le cas échéant) : {{ association:siren }}'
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
                text: 'E-mail : {{ association:email }}'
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
                text: 'Téléphone : {{ association:telephone }}'
  -
    type: heading
    attrs:
      level: 2
      textAlign: left
    content:
      -
        type: text
        text: 'Directeur·rice de la publication'
  -
    type: paragraph
    attrs:
      textAlign: left
    content:
      -
        type: text
        text: "{{ association:responsable_publication }}, en qualité de {{ association:responsable_qualite }} de l'association."
  -
    type: heading
    attrs:
      level: 2
      textAlign: left
    content:
      -
        type: text
        text: Hébergement
  -
    type: paragraph
    attrs:
      textAlign: left
    content:
      -
        type: text
        text: 'Le site est hébergé par :'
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
                text: '{{ association:hebergeur_nom }}'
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
                text: '{{ association:hebergeur_adresse }}'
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
                text: '{{ association:hebergeur_telephone }}'
  -
    type: heading
    attrs:
      level: 2
      textAlign: left
    content:
      -
        type: text
        text: 'Conception et réalisation'
  -
    type: paragraph
    attrs:
      textAlign: left
    content:
      -
        type: text
        text: "[Prénom Nom ou nom de la structure du développeur], bénévolement pour l'association."
  -
    type: heading
    attrs:
      level: 2
      textAlign: left
    content:
      -
        type: text
        text: 'Propriété intellectuelle'
  -
    type: paragraph
    attrs:
      textAlign: left
    content:
      -
        type: text
        text: "L'ensemble des contenus de ce site (textes, analyses, logos, illustrations, photographies) est la propriété de l'association {{ association:nom }} ou de leurs auteurs respectifs, sauf mention contraire."
  -
    type: paragraph
    attrs:
      textAlign: left
    content:
      -
        type: text
        text: "Toute reproduction ou réutilisation, totale ou partielle, sans autorisation préalable est interdite. Les citations courtes sont autorisées à condition de mentionner la source et d'inclure un lien vers la page d'origine."
  -
    type: paragraph
    attrs:
      textAlign: left
    content:
      -
        type: text
        text: "L'illustration « Le COVID loooong » est utilisée avec l'autorisation de son auteur·rice : [Crédit de l'illustration]."
  -
    type: heading
    attrs:
      level: 2
      textAlign: left
    content:
      -
        type: text
        text: "Droit à l'image"
  -
    type: paragraph
    attrs:
      textAlign: left
    content:
      -
        type: text
        text: 'Les personnes apparaissant sur les photographies publiées sur ce site peuvent demander le retrait de leur image à tout moment en écrivant à {{ association:email }}.'
  -
    type: heading
    attrs:
      level: 2
      textAlign: left
    content:
      -
        type: text
        text: 'Avertissement médical'
  -
    type: paragraph
    attrs:
      textAlign: left
    content:
      -
        type: text
        text: '{{ avertissement_medical:texte }}'
  -
    type: heading
    attrs:
      level: 2
      textAlign: left
    content:
      -
        type: text
        text: 'Liens externes'
  -
    type: paragraph
    attrs:
      textAlign: left
    content:
      -
        type: text
        text: "Le site peut contenir des liens vers d'autres sites. L'association n'exerce aucun contrôle sur leur contenu et ne peut être tenue responsable de celui-ci."
---
