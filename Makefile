up:
	cd ../../docker_paydo/dlocal/dev && make up
kill:
	cd ../../docker_paydo/dlocal/dev && make kill
exec:
	cd ../../docker_paydo/dlocal/dev && make exec
cs-fixer:
	./vendor/bin/php-cs-fixer --config=./.php-cs-fixer.dist.php fix --dry-run --diff
cs-fixer-fix:
	./vendor/bin/php-cs-fixer --config=./.php-cs-fixer.dist.php fix
phpstan:
	./vendor/bin/phpstan analyse ./src -l 5 -c ./vendor/payment-op/coding-standards/rules/phpstan/phpstan.neon
psalm: # [inside]
	./vendor/bin/psalm
cs:
	make cs-fixer && make phpstan && make psalm
cs_fix:
	make cs-fixer-fix
