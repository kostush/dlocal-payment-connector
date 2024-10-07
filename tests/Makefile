test:
	make test-unit && make test-integration && make test-acceptance
test-unit:
	../vendor/bin/phpunit -c ./phpunit.xml.dist --no-coverage --testsuite unit
test-integration:
	../vendor/bin/phpunit -c ./phpunit.xml.dist --no-coverage --testsuite integration
test-acceptance:
	../vendor/bin/phpunit -c ./phpunit.xml.dist --no-coverage --testsuite acceptance
u:
	make test-unit
i:
	make test-integration
a:
	make test-acceptance
