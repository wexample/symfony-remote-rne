<?php

namespace Wexample\SymfonyRemoteRne\Service;

use DateTimeImmutable;
use Wexample\PhpRemote\Exception\RemoteException;
use Wexample\SymfonyRemoteRne\Class\Mayor;

/**
 * A line of the mayors' file, by the columns its header names: their order
 * is the file's, their names the contract.
 */
class RneMayorParser
{
    public const array COLUMNS = [
        'departmentCode' => 'Code du département',
        'departmentName' => 'Libellé du département',
        'communeCode' => 'Code de la commune',
        'communeName' => 'Libellé de la commune',
        'familyName' => "Nom de l'élu",
        'givenName' => "Prénom de l'élu",
        'sex' => 'Code sexe',
        'birthDate' => 'Date de naissance',
        'mandateStart' => 'Date de début du mandat',
        'functionStart' => 'Date de début de la fonction',
    ];

    /**
     * Where each column sits in a line, read from the header.
     *
     * @param list<string> $header
     *
     * @return array<string, int> by the keys of COLUMNS
     *
     * @throws RemoteException when the header lacks a column: the format changed
     */
    public function readHeader(array $header): array
    {
        // The file opens on a byte order mark now and then.
        $header = array_map(static fn (string $name): string => trim(preg_replace('/^\x{FEFF}/u', '', $name)), $header);
        $positions = [];

        foreach (self::COLUMNS as $key => $name) {
            $position = array_search($name, $header, true);

            if (false === $position) {
                throw new RemoteException(RneClient::KEY, sprintf('The mayors\' file has no "%s" column: the format changed.', $name));
            }

            $positions[$key] = $position;
        }

        return $positions;
    }

    /**
     * @param list<string|null>  $line
     * @param array<string, int> $positions readHeader()
     *
     * @return Mayor|null null for a line naming no one, or born on no date
     */
    public function parse(
        array $line,
        array $positions
    ): ?Mayor {
        $value = static fn (string $key): string => trim((string) ($line[$positions[$key]] ?? ''));
        $birthDate = $this->date($value('birthDate'));

        if ('' === $value('familyName') || '' === $value('communeCode') || null === $birthDate) {
            return null;
        }

        return new Mayor(
            communeCode: $value('communeCode'),
            communeName: $value('communeName'),
            departmentCode: $value('departmentCode'),
            departmentName: $value('departmentName'),
            familyName: $value('familyName'),
            givenName: $value('givenName'),
            sex: $value('sex') ?: null,
            birthDate: $birthDate,
            mandateStart: $this->date($value('mandateStart')),
            functionStart: $this->date($value('functionStart')),
        );
    }

    private function date(string $value): ?DateTimeImmutable
    {
        return DateTimeImmutable::createFromFormat('!Y-m-d', $value) ?: null;
    }
}
