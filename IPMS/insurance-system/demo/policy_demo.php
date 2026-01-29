<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Insurance\Services\PolicyIssuanceService;
use Insurance\Services\UnderwritingService;
use Insurance\ValueObjects\Money;
use Insurance\ValueObjects\PolicyStatus;
use Insurance\Exceptions\ValidationException;
use DateTimeImmutable;

class PolicyDemoApp
{
    private PolicyIssuanceService $issuanceService;
    private UnderwritingService $underwritingService;
    private array $policies = [];
    private array $customers = [];

    public function __construct()
    {
        $this->issuanceService = new PolicyIssuanceService();
        $this->underwritingService = new UnderwritingService();
        $this->loadSampleData();
    }

    private function loadSampleData(): void
    {
        // No preloaded customers
        $this->customers = [];
    }

    public function run(): void
    {
        while (true) {
            $this->displayMainMenu();
            $choice = $this->getInput('Choose option: ');

            switch ($choice) {
                case '1':
                    $this->createNewPolicy();
                    break;
                case '2':
                    $this->viewAllPolicies();
                    break;
                case '3':
                    $this->policyOperations();
                    break;
                case '4':
                    $this->customerManagement();
                    break;
                case '5':
                    $this->generateReports();
                    break;
                case '0':
                    echo $this->colorize("\n✓ Thank you for using Insurance Policy Management System!\n", 'green');
                    exit(0);
                default:
                    echo $this->colorize("Invalid option. Please try again.\n", 'red');
            }
        }
    }

    private function displayMainMenu(): void
    {
        $this->clearScreen();
        echo $this->colorize("\n=== Insurance Policy Management System ===\n\n", 'cyan');
        echo "[1] Create New Policy\n";
        echo "[2] View All Policies\n";
        echo "[3] Policy Operations\n";
        echo "[4] Customer Management\n";
        echo "[5] Generate Reports\n";
        echo "[0] Exit\n\n";
    }

    private function createNewPolicy(): void
    {
        $this->clearScreen();
        echo $this->colorize("\n=== Create New Policy ===\n\n", 'cyan');
        echo "[1] Vehicle Insurance\n";
        echo "[2] Health Insurance\n";
        echo "[3] Life Insurance\n";
        echo "[4] Back to Main Menu\n\n";

        $type = $this->getInput('Select policy type: ');

        switch ($type) {
            case '1':
                $this->createVehiclePolicy();
                break;
            case '2':
                $this->createHealthPolicy();
                break;
            case '3':
                $this->createLifePolicy();
                break;
            case '4':
                return;
            default:
                echo $this->colorize("Invalid option.\n", 'red');
        }
    }

    private function createVehiclePolicy(): void
    {
        $this->clearScreen();
        echo $this->colorize("\n=== Vehicle Insurance Details ===\n\n", 'cyan');

        try {
            // Customer info
            $this->displayCustomers();
            $customerId = (int) $this->getInput('Select customer (ID): ');
            $customer = $this->findCustomer($customerId);
            
            if (!$customer) {
                echo $this->colorize("Customer not found.\n", 'red');
                return;
            }

            // Vehicle info
            $vehicleData = [
                'make' => $this->getInput(prompt: 'Vehicle Make: '),
                'model' => $this->getInput(prompt: 'Vehicle Model: '),
                'year' => (int) $this->getInput(prompt: 'Year: '),
                'value' => (float) $this->getInput(prompt: 'Value (₹): '),
                'engine_capacity' => (int) $this->getInput(prompt: 'Engine Capacity (cc): '),
                'type' => 'car',
                'registration' => 'REG-' . strtoupper(string: substr(string: $customer['name'], offset: 0, length: 3)) . '-' . rand(min: 1000, max: 9999),
                'driver_age' => (int) $this->getInput(prompt: 'Driver Age: '),
                'claim_history' => (int) $this->getInput(prompt: 'Claims in Last 5 Years: '),
            ];

            $startDate = new DateTimeImmutable();
            $endDate = $startDate->modify('+1 year');

            $policy = $this->issuanceService->createVehiclePolicy(
                $customer,
                $vehicleData,
                $startDate,
                $endDate
            );

            // Assess risk
            $risk = $this->underwritingService->assessRisk($policy, $vehicleData);
            $policy->setRiskAssessment($risk);

            // Calculate final premium with discounts
            $discounts = [
                'claim_free_years' => $vehicleData['claim_history'] === 0 ? 3 : 0,
                'early_payment' => true,
                'loyalty_years' => 0,
            ];

            $finalPremium = $this->underwritingService->calculateFinalPremium($policy, $discounts);
            $policy->setPremium($finalPremium);

            // Display breakdown
            $breakdown = $this->underwritingService->getPremiumBreakdown($policy, $vehicleData, $discounts);
            $this->displayPremiumBreakdown($breakdown);

            // Save policy
            if ($this->getInput('Save policy? [y/n]: ') === 'y') {
                $this->policies[] = $policy;
                $this->issuanceService->submitForReview($policy);
                echo $this->colorize("\n✓ Policy created successfully! Policy #" . $policy->getPolicyNumber() . "\n", 'green');
                $this->getInput('Press Enter to continue...');
            }
        } catch (ValidationException $e) {
            echo $this->colorize("\n✗ Validation Error:\n", 'red');
            foreach ($e->getErrors() as $error) {
                echo $this->colorize("  • $error\n", 'red');
            }
            $this->getInput('Press Enter to continue...');
        } catch (\Exception $e) {
            echo $this->colorize("\n✗ Error: " . $e->getMessage() . "\n", 'red');
            $this->getInput('Press Enter to continue...');
        }
    }

    private function createHealthPolicy(): void
    {
        $this->clearScreen();
        echo $this->colorize("\n=== Health Insurance Details ===\n\n", 'cyan');

        try {
            $this->displayCustomers();
            $customerId = (int) $this->getInput('Select customer (ID): ');
            $customer = $this->findCustomer($customerId);
            
            if (!$customer) {
                echo $this->colorize("Customer not found.\n", 'red');
                return;
            }

            $healthData = [
                'age' => (int) $this->getInput('Age: '),
                'coverage_amount' => (float) $this->getInput('Coverage Amount (₹): '),  // Changed to INR
                'family_size' => (int) $this->getInput('Family Size: '),
                'pre_existing_conditions' => [],
                'health_status' => 'good',
            ];

            $startDate = new DateTimeImmutable();
            $endDate = $startDate->modify('+1 year');

            $policy = $this->issuanceService->createHealthPolicy(
                $customer,
                $healthData,
                $startDate,
                $endDate
            );

            // Assess risk
            $risk = $this->underwritingService->assessRisk($policy, $healthData);
            $policy->setRiskAssessment($risk);

            $discounts = ['loyalty_years' => 1, 'early_payment' => true];
            $finalPremium = $this->underwritingService->calculateFinalPremium($policy, $discounts);
            $policy->setPremium($finalPremium);

            $breakdown = $this->underwritingService->getPremiumBreakdown($policy, $healthData, $discounts);
            $this->displayPremiumBreakdown($breakdown);

            if ($this->getInput('Save policy? [y/n]: ') === 'y') {
                $this->policies[] = $policy;
                $this->issuanceService->submitForReview($policy);
                echo $this->colorize("\n✓ Policy created successfully! Policy #" . $policy->getPolicyNumber() . "\n", 'green');
                $this->getInput('Press Enter to continue...');
            }
        } catch (ValidationException $e) {
            echo $this->colorize("\n✗ Validation Error:\n", 'red');
            foreach ($e->getErrors() as $error) {
                echo $this->colorize("  • $error\n", 'red');
            }
            $this->getInput('Press Enter to continue...');
        } catch (\Exception $e) {
            echo $this->colorize("\n✗ Error: " . $e->getMessage() . "\n", 'red');
            $this->getInput('Press Enter to continue...');
        }
    }

    private function createLifePolicy(): void
    {
        $this->clearScreen();
        echo $this->colorize("\n=== Life Insurance Details ===\n\n", 'cyan');

        try {
            $this->displayCustomers();
            $customerId = (int) $this->getInput('Select customer (ID): ');
            $customer = $this->findCustomer($customerId);
            
            if (!$customer) {
                echo $this->colorize("Customer not found.\n", 'red');
                return;
            }

            $lifeData = [
                'age' => (int) $this->getInput('Age: '),
                'sum_assured' => (float) $this->getInput('Sum Assured (₹): '),  // Changed from default calculation
                'term' => (int) $this->getInput('Policy Term (years): '),
                'health_status' => 'good',
                'occupation_risk' => 'standard',
            ];

            $startDate = new DateTimeImmutable();
            $endDate = $startDate->modify('+' . $lifeData['term'] . ' years');

            $policy = $this->issuanceService->createLifePolicy(
                $customer,
                $lifeData,
                $startDate,
                $endDate
            );

            // Assess risk
            $risk = $this->underwritingService->assessRisk($policy, $lifeData);
            $policy->setRiskAssessment($risk);

            $discounts = ['early_payment' => true];
            $finalPremium = $this->underwritingService->calculateFinalPremium($policy, $discounts);
            $policy->setPremium($finalPremium);

            $breakdown = $this->underwritingService->getPremiumBreakdown($policy, $lifeData, $discounts);
            $this->displayPremiumBreakdown($breakdown);

            if ($this->getInput('Save policy? [y/n]: ') === 'y') {
                $this->policies[] = $policy;
                $this->issuanceService->submitForReview($policy);
                echo $this->colorize("\n✓ Policy created successfully! Policy #" . $policy->getPolicyNumber() . "\n", 'green');
                $this->getInput('Press Enter to continue...');
            }
        } catch (ValidationException $e) {
            echo $this->colorize("\n✗ Validation Error:\n", 'red');
            foreach ($e->getErrors() as $error) {
                echo $this->colorize("  • $error\n", 'red');
            }
            $this->getInput('Press Enter to continue...');
        } catch (\Exception $e) {
            echo $this->colorize("\n✗ Error: " . $e->getMessage() . "\n", 'red');
            $this->getInput('Press Enter to continue...');
        }
    }

    private function viewAllPolicies(): void
    {
        $this->clearScreen();
        echo $this->colorize("\n=== All Policies ===\n\n", 'cyan');

        if (empty($this->policies)) {
            echo $this->colorize("No policies found.\n", 'yellow');
            $this->getInput('Press Enter to continue...');
            return;
        }

        foreach ($this->policies as $index => $policy) {
            echo $this->colorize(sprintf("%d. ", $index + 1), 'cyan');
            echo sprintf("Policy #%s | ", $policy->getPolicyNumber());
            echo sprintf("Customer: %s | ", $policy->getCustomer()['name']);
            echo sprintf("Type: %s | ", $policy->getPolicyType());
            echo sprintf("Status: %s | ", $policy->getStatus());
            echo sprintf("Premium: %s\n", $policy->getPremium()->format());
        }

        $this->getInput('\nPress Enter to continue...');
    }

    private function policyOperations(): void
    {
        $this->clearScreen();
        echo $this->colorize("\n=== Policy Operations ===\n\n", 'cyan');
        echo "[1] Approve Policy\n";
        echo "[2] Cancel Policy\n";
        echo "[3] View Policy Details\n";
        echo "[4] Back to Main Menu\n\n";

        $choice = $this->getInput('Choose operation: ');

        switch ($choice) {
            case '1':
                $this->approvePolicy();
                break;
            case '2':
                $this->cancelPolicy();
                break;
            case '3':
                $this->viewPolicyDetails();
                break;
        }
    }

    private function approvePolicy(): void
    {
        $this->clearScreen();
        echo $this->colorize("\n=== Approve Policy ===\n\n", 'cyan');

        $this->displayPolicies();
        $index = (int) $this->getInput('Select policy number: ') - 1;

        if (!isset($this->policies[$index])) {
            echo $this->colorize("Invalid policy.\n", 'red');
            $this->getInput('Press Enter to continue...');
            return;
        }

        try {
            $policy = $this->policies[$index];
            $this->issuanceService->approvePolicy($policy);
            echo $this->colorize("\n✓ Policy approved successfully!\n", 'green');
            $this->getInput('Press Enter to continue...');
        } catch (\Exception $e) {
            echo $this->colorize("\n✗ Error: " . $e->getMessage() . "\n", 'red');
            $this->getInput('Press Enter to continue...');
        }
    }

    private function cancelPolicy(): void
    {
        $this->clearScreen();
        echo $this->colorize("\n=== Cancel Policy ===\n\n", 'cyan');

        $this->displayPolicies();
        $index = (int) $this->getInput('Select policy number: ') - 1;

        if (!isset($this->policies[$index])) {
            echo $this->colorize("Invalid policy.\n", 'red');
            $this->getInput('Press Enter to continue...');
            return;
        }

        try {
            $policy = $this->policies[$index];
            $reason = $this->getInput('Cancellation reason: ');
            $refund = $policy->cancel(new DateTimeImmutable(), $reason);

            echo $this->colorize("\n✓ Policy cancelled successfully!\n", 'green');
            echo sprintf("Refund Amount (after 5%% fee): %s\n", $refund->format());
            $this->getInput('Press Enter to continue...');
        } catch (\Exception $e) {
            echo $this->colorize("\n✗ Error: " . $e->getMessage() . "\n", 'red');
            $this->getInput('Press Enter to continue...');
        }
    }

    private function viewPolicyDetails(): void
    {
        $this->clearScreen();
        echo $this->colorize("\n=== View Policy Details ===\n\n", 'cyan');

        $this->displayPolicies();
        $index = (int) $this->getInput('Select policy number: ') - 1;

        if (!isset($this->policies[$index])) {
            echo $this->colorize("Invalid policy.\n", 'red');
            $this->getInput('Press Enter to continue...');
            return;
        }

        $policy = $this->policies[$index];
        $details = $policy->getDetails();

        echo $this->colorize("\n=== Policy Details ===\n\n", 'cyan');
        echo sprintf("Policy Number: %s\n", $details['policy_number']);
        echo sprintf("Type: %s\n", $details['type']);
        echo sprintf("Status: %s\n", $details['status']);
        echo sprintf("Customer: %s\n", $details['customer']['name']);
        echo sprintf("Premium: %s\n", $details['premium']);
        echo sprintf("Start Date: %s\n", $details['start_date']);
        echo sprintf("End Date: %s\n", $details['end_date']);
        echo sprintf("Risk Score: %.2f\n", $details['risk_score']);

        echo $this->colorize("\nStatus History:\n", 'yellow');
        foreach ($policy->getStatusHistory() as $entry) {
            echo sprintf("  • %s -> %s (%s)\n", 
                $entry['timestamp']->format('Y-m-d H:i'),
                $entry['status'],
                $entry['reason']
            );
        }

        $this->getInput('\nPress Enter to continue...');
    }

    private function customerManagement(): void
    {
        $this->clearScreen();
        echo $this->colorize("\n=== Customer Management ===\n\n", 'cyan');
        echo "[1] View Customers\n";
        echo "[2] Add Customer\n";
        echo "[3] Back to Main Menu\n\n";

        $choice = $this->getInput('Choose option: ');

        switch ($choice) {
            case '1':
                $this->viewCustomers();
                break;
            case '2':
                $this->addCustomer();
                break;
        }
    }

    private function viewCustomers(): void
    {
        $this->clearScreen();
        echo $this->colorize("\n=== Customers ===\n\n", 'cyan');

        foreach ($this->customers as $customer) {
            echo sprintf("ID: %d | Name: %s | Email: %s | Phone: %s\n",
                $customer['id'],
                $customer['name'],
                $customer['email'],
                $customer['phone']
            );
        }

        $this->getInput('\nPress Enter to continue...');
    }

    private function addCustomer(): void
    {
        $this->clearScreen();
        echo $this->colorize("\n=== Add Customer ===\n\n", 'cyan');

        $nextId = empty($this->customers) ? 1 : max(array_column($this->customers, 'id')) + 1;
        
        $customer = [
            'id' => $nextId,
            'name' => $this->getInput('Customer Name: '),
            'email' => $this->getInput('Email: '),
            'phone' => $this->getInput('Phone: '),
        ];

        $this->customers[] = $customer;
        echo $this->colorize("\n✓ Customer added successfully!\n", 'green');
        $this->getInput('Press Enter to continue...');
    }

    private function generateReports(): void
    {
        $this->clearScreen();
        echo $this->colorize("\n=== Reports ===\n\n", 'cyan');

        echo $this->colorize("Policies by Status:\n", 'yellow');
        $statuses = ['DRAFT', 'PENDING_REVIEW', 'ACTIVE', 'EXPIRED', 'CANCELLED'];
        foreach ($statuses as $status) {
            $count = count(array_filter($this->policies, function ($p) use ($status) {
                return $p->getStatus()->getValue() === $status;
            }));
            echo sprintf("  • %s: %d\n", $status, $count);
        }

        echo $this->colorize("\nTotal Policies by Type:\n", 'yellow');
        $types = ['VEHICLE', 'HEALTH', 'LIFE', 'PROPERTY'];
        foreach ($types as $type) {
            $count = count(array_filter($this->policies, function ($p) use ($type) {
                return $p->getPolicyType() === $type;
            }));
            echo sprintf("  • %s: %d\n", $type, $count);
        }

        $totalPremium = array_reduce($this->policies, function ($sum, $policy) {
            return $sum + $policy->getPremium()->getAmount();
        }, 0);

        echo $this->colorize("\nFinancial Summary:\n", 'yellow');
        echo sprintf("  • Total Policies: %d\n", count($this->policies));
        echo sprintf("  • Total Annual Premium: ₹%.2f\n", $totalPremium);

        $this->getInput('\nPress Enter to continue...');
    }

    // Helper Methods
    private function displayCustomers(): void
    {
        echo $this->colorize("Available Customers:\n", 'yellow');
        foreach ($this->customers as $customer) {
            echo sprintf("  [%d] %s\n", $customer['id'], $customer['name']);
        }
        echo "\n";
    }

    private function displayPolicies(): void
    {
        echo $this->colorize("Available Policies:\n", 'yellow');
        foreach ($this->policies as $index => $policy) {
            echo sprintf("  [%d] %s - %s (%s)\n",
                $index + 1,
                $policy->getPolicyNumber(),
                $policy->getCustomer()['name'],
                $policy->getPolicyType()
            );
        }
        echo "\n";
    }

    private function displayPremiumBreakdown(array $breakdown): void
    {
        echo $this->colorize("\n=== Premium Breakdown ===\n\n", 'cyan');
        echo sprintf("Base Premium:        %s\n", $breakdown['base_premium']);
        echo sprintf("Risk Adjustment:     %s\n", $breakdown['risk_adjustment']);
        echo sprintf("Risk Score:          %s\n", $breakdown['risk_score']);
        echo sprintf("Discount:            %s\n", $breakdown['discount']);
        echo $this->colorize("---------------------------------\n", 'cyan');
        echo sprintf("Final Annual Premium: %s\n\n", $breakdown['final_premium']);
    }

    private function findCustomer(int $id): ?array
    {
        foreach ($this->customers as $customer) {
            if ($customer['id'] === $id) {
                return $customer;
            }
        }
        return null;
    }

    private function getInput(string $prompt): string
    {
        echo $prompt;
        return trim(fgets(STDIN));
    }

    private function clearScreen(): void
    {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            system('cls');
        } else {
            system('clear');
        }
    }

    private function colorize(string $text, string $color): string
    {
        $colors = [
            'red' => "\033[91m",
            'green' => "\033[92m",
            'yellow' => "\033[93m",
            'cyan' => "\033[96m",
            'reset' => "\033[0m",
        ];

        return ($colors[$color] ?? '') . $text . $colors['reset'];
    }
}

// Run the application
$app = new PolicyDemoApp();
$app->run();
