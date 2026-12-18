<?php

namespace App\Enums;

/**
 * Alcance de quem consulta Course, Node e Lesson dentro do proprio tenant.
 * Ver docs/access-control.md, "Visibilidade de conteudo por tenant / customer".
 */
enum ContentVisibility: string
{
    /** Conteudo sem customer e do proprio customer (Student, Trainer e Manager) */
    case OWN_CUSTOMER = 'own_customer';

    /** all o conteudo do tenant, de qualquer customer (Director) */
    case WHOLE_TENANT = 'whole_tenant';

    /** Somente o conteudo global: instrutor do tenant default sem customer (rotas publicas) */
    case GLOBAL = 'global';
}
