<?php

return [
    'enabled'      => filter_var(getenv('LDAP_ENABLED') ?: false, FILTER_VALIDATE_BOOLEAN),
    'host'         => getenv('LDAP_HOST')    ?: 'ldap://dc.ineo.local',
    'port'         => (int)(getenv('LDAP_PORT') ?: 389),
    'ssl'          => filter_var(getenv('LDAP_SSL') ?: false, FILTER_VALIDATE_BOOLEAN),
    'tls'          => filter_var(getenv('LDAP_TLS') ?: true,  FILTER_VALIDATE_BOOLEAN),
    'base_dn'      => getenv('LDAP_BASE_DN')  ?: 'dc=ineo,dc=local',
    'bind_dn'      => getenv('LDAP_BIND_DN')  ?: 'cn=wiki-svc,ou=Services,dc=ineo,dc=local',
    'bind_pass'    => getenv('LDAP_BIND_PASS') ?: '',
    'user_dn'      => getenv('LDAP_USER_DN')  ?: 'ou=Users,dc=ineo,dc=local',
    'user_filter'  => '(&(objectClass=user)(sAMAccountName=%s)(!(userAccountControl:1.2.840.113556.1.4.803:=2)))',
    'group_dn'     => getenv('LDAP_GROUP_DN') ?: 'ou=Groups,dc=ineo,dc=local',
    'group_filter' => '(&(objectClass=group)(member=%s))',
    'attributes'   => [
        'uid'        => 'sAMAccountName',
        'name'       => 'displayName',
        'email'      => 'mail',
        'firstname'  => 'givenName',
        'lastname'   => 'sn',
        'groups'     => 'memberOf',
        'department' => 'department',
        'title'      => 'title',
    ],
    'admin_group'  => getenv('LDAP_ADMIN_GROUP') ?: 'CN=Wiki-Admins,ou=Groups,dc=ineo,dc=local',
    'timeout'      => 5,
];
