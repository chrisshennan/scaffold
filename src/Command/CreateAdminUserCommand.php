<?php

declare(strict_types=1);

namespace App\Command;

use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Scaffold\CoreBundle\Factory\UserFactory;
use Scaffold\CoreBundle\Repository\UserRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Validator\ValidatorInterface;

use function is_string;
use function sprintf;

#[AsCommand(
    name: 'app:user:create-admin',
    description: 'Creates the site admin user (use --force to overwrite an existing user). The password is prompted for, or read from an environment variable.',
)]
final class CreateAdminUserCommand extends Command
{
    private const int MIN_PASSWORD_LENGTH = 12;

    public function __construct(
        private readonly UserFactory $userFactory,
        private readonly UserRepository $userRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly EntityManagerInterface $entityManager,
        private readonly ValidatorInterface $validator,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('email', null, InputOption::VALUE_REQUIRED, 'Email address used to log in (prompted when omitted).')
            ->addOption('first-name', null, InputOption::VALUE_REQUIRED, 'First name.', 'Admin')
            ->addOption('surname', null, InputOption::VALUE_REQUIRED, 'Surname.', 'User')
            ->addOption('force', null, InputOption::VALUE_NONE, 'Overwrite the password, name and roles of an existing user.')
            ->addOption('password-env', null, InputOption::VALUE_REQUIRED, 'Name of an environment variable holding the password (prompted, hidden, when omitted).')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $email = $input->getOption('email');
        if (!is_string($email) || $email === '') {
            $email = $input->isInteractive() ? $io->ask('Email address') : null;
        }
        $email = is_string($email) ? trim($email) : '';
        if ($email === '' || $this->validator->validate($email, new Email())->count() > 0) {
            $io->error('A valid --email is required.');

            return Command::INVALID;
        }

        $user = $this->userRepository->findOneBy(['email' => $email]);
        if ($user !== null && !$input->getOption('force')) {
            $io->error(sprintf('User %s already exists. Pass --force to overwrite their password and roles.', $email));

            return Command::FAILURE;
        }

        $password = $this->readPassword($input, $io);
        if ($password === null) {
            return Command::INVALID;
        }
        if (mb_strlen($password) < self::MIN_PASSWORD_LENGTH) {
            $io->error(sprintf('The password must be at least %d characters.', self::MIN_PASSWORD_LENGTH));

            return Command::INVALID;
        }

        $created = $user === null;
        if ($user === null) {
            $user = $this->userFactory->create();
            $user->setEmail($email);
            $user->setCreatedAt(new DateTime());
        }

        $user->setFirstName((string) $input->getOption('first-name'));
        $user->setSurname((string) $input->getOption('surname'));
        $user->setRoles(['ROLE_SITE_ADMIN']);
        $user->setIsVerified(true);
        $user->setUpdatedAt(new DateTime());
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success(sprintf('Admin user %s %s.', $email, $created ? 'created' : 'updated'));

        return Command::SUCCESS;
    }

    private function readPassword(InputInterface $input, SymfonyStyle $io): ?string
    {
        $envName = $input->getOption('password-env');
        if (is_string($envName) && $envName !== '') {
            $value = getenv($envName);
            if ($value === false || $value === '') {
                $io->error(sprintf('Environment variable "%s" is not set or empty.', $envName));

                return null;
            }

            return $value;
        }

        if (!$input->isInteractive()) {
            $io->error('No terminal to prompt on: use --password-env=<VARIABLE>.');

            return null;
        }

        $question = new Question('Password (input hidden)');
        $question->setHidden(true)->setHiddenFallback(false);
        $first = $io->askQuestion($question);

        $confirm = new Question('Repeat password');
        $confirm->setHidden(true)->setHiddenFallback(false);
        if ($first !== $io->askQuestion($confirm)) {
            $io->error('Passwords do not match.');

            return null;
        }

        return is_string($first) ? $first : null;
    }
}
