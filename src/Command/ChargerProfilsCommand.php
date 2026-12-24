<?php

namespace App\Command;

use App\Entity\Profil;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:charger-profils',
    description: 'Add a short description for your command',
)]
class ChargerProfilsCommand extends Command
{
    public function __construct(private EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('arg1', InputArgument::OPTIONAL, 'Argument description')
            ->addOption('option1', null, InputOption::VALUE_NONE, 'Option description')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $donnees = [
            ["Lune29", "1998-05-12", "Brest", "Cinéma et randonnée."],
            ["Pixel35", "1995-11-03", "Rennes", "Jeux et cuisine."],
            ["Maree29", "2000-02-18", "Brest", "Musique et voile."],
            ["Escapade", "1993-08-21", "Quimper", "Voyages et lecture."],
            ["Soleil22", "2001-07-14", "Rennes",  "Photographie et cafés."],
            ["Vagues56", "1996-03-30", "Quimper", "Surf et cinéma."],
            ["Brume29",  "1989-12-09", "Brest",   "Lecture et balades."],
            ["Cactus35", "2004-09-25", "Rennes",  "Jeux de société et dessin."],
            ["Horizon29","1991-06-17", "Quimper", "Course à pied et cuisine."],
            ["Nova35",   "1999-01-08", "Rennes",  "Musique et théâtre."],
            ["Galet29",  "2005-04-02", "Brest",   "Plongée et cinéma."],
            ["Mistral",  "1985-10-21", "Brest",   "Voyages et photographie."],
        ];
        $repo = $this->em->getRepository(Profil::class);
        foreach ($donnees as [$pseudo, $date, $ville, $description]) {
            if ($repo->findOneBy(["pseudo" => $pseudo])) {
                continue;
            }
            $profil = new Profil();
            $profil->setPseudo($pseudo);
            $profil->setDateNaissance(new \DateTimeImmutable($date));
            $profil->setVille($ville);
            $profil->setDescription($description);
            $this->em->persist($profil);
        }
        $this->em->flush();
        $output->writeln("Profils enregistrés.");
        return Command::SUCCESS;
    }
}
