#!/usr/bin/env python3
"""Générer des brouillons Markdown à partir d'une déclaration locale renseignée par l'éditeur."""
import argparse
import json
from pathlib import Path


def field(obj, key):
    value = obj.get(key)
    return value.strip() if isinstance(value, str) and value.strip() else "[À RENSEIGNER]"


def generate(data):
    lines = ["# Brouillon — politique de confidentialité et traceurs", "",
             "À vérifier et valider avant publication. Aucun contrôle juridique automatique.", "",
             "## Responsable du traitement", field(data, "controller"), "",
             "Contact pour l’exercice des droits : " + field(data, "rights_contact"), "",
             "Hébergement : " + field(data, "hosting"), "",
             "## Traitements de données"]
    for entry in data.get("processing", []):
        lines += ["", "### " + field(entry, "purpose")]
        for label, key in [("Données", "data"), ("Base juridique", "basis"), ("Destinataires", "recipients"),
                           ("Conservation", "retention"), ("Transferts hors EEE et garanties", "transfers")]:
            lines.append("- " + label + " : " + field(entry, key))
    if not data.get("processing"):
        lines += ["[À RENSEIGNER : traitements réellement mis en œuvre]"]
    lines += ["", "## Cookies et autres traceurs"]
    for entry in data.get("trackers", []):
        lines += ["", "### " + field(entry, "name")]
        for label, key in [("Fournisseur", "provider"), ("Finalité", "purpose"), ("Durée", "retention"),
                           ("Consentement ou exemption justifiée", "consent"), ("Documentation", "policy")]:
            lines.append("- " + label + " : " + field(entry, key))
    if not data.get("trackers"):
        lines += ["[À VÉRIFIER : inventaire des traceurs, y compris les traceurs nécessaires]"]
    lines += ["", "Gestion des choix et retrait : " + field(data, "choice_method"), "",
              "## Droits des personnes",
              "Selon la situation et la base juridique du traitement, les personnes peuvent demander l’accès à leurs données, leur rectification, leur effacement, la limitation du traitement, la portabilité et s’opposer au traitement. Elles peuvent retirer leur consentement lorsqu’il constitue la base du traitement et introduire une réclamation auprès de la CNIL (https://www.cnil.fr).",
              "", "Modalités d’exercice : " + field(data, "rights_method"), "",
              "## Mentions légales — informations à compléter",
              "- Éditeur : " + field(data, "publisher"),
              "- Coordonnées et informations légales de l’éditeur : " + field(data, "publisher_details"),
              "- Direction de publication : " + field(data, "publication_director"),
              "- Hébergeur : " + field(data, "hosting"),
              "", "Vérifier les mentions spécifiques à l’activité, les contrats de sous-traitance et tous les champs avant publication."]
    return "\n".join(lines) + "\n"


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("declaration", type=Path)
    parser.add_argument("output", type=Path)
    args = parser.parse_args()
    args.output.write_text(generate(json.loads(args.declaration.read_text(encoding="utf-8"))), encoding="utf-8")
