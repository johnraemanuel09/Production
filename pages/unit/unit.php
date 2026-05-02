<?php
include '../../includes/header.php';
include '../../includes/conn.php';
include '../../includes/session.php';
include '../../includes/check-permission.php';

// Fetch units
$unitQuery = "SELECT * FROM units";
$unitResult = $conn->query($unitQuery);

// Fetch conversion rules
$ruleQuery = "SELECT r.rule_id, u1.unit_name AS base_unit, u2.unit_name AS target_unit, r.conversion_factor
              FROM unit_conversions r
              JOIN units u1 ON r.base_unit_id = u1.unit_id
              JOIN units u2 ON r.target_unit_id = u2.unit_id";
$ruleResult = $conn->query($ruleQuery);
?>

<body class="hold-transition sidebar-mini">
<div class="wrapper">

    <?php include '../../includes/navbar.php'; ?>
    <?php include '../../includes/sidebar.php'; ?>

    <div class="content-wrapper">

        <!-- HEADER -->
        <div class="content-header">
            <div class="container-fluid">
                <h1 class="m-0">Unit Management</h1>
            </div>
        </div>

        <!-- MAIN CONTENT -->
        <section class="content">
            <div class="container-fluid">

                <div class="row">

                    <!-- ================= EXISTING UNITS ================= -->
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header bg-info">
                                <h3 class="card-title">Existing Units</h3>
                            </div>

                            <div class="card-body">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Unit ID</th>
                                            <th>Unit Name</th>
                                            <th>Unit Type</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($unit = $unitResult->fetch_assoc()) { ?>
                                            <tr>
                                                <td><?= $unit['unit_id']; ?></td>
                                                <td><?= $unit['unit_name']; ?></td>
                                                <td><?= $unit['unit_type'] ?? 'N/A'; ?></td>
                                                <td>
                                                    <form action="ctrl-unit/delete-unit.php" method="POST" style="display:inline;">
                                                        <input type="hidden" name="unit_id" value="<?= $unit['unit_id']; ?>">
                                                        <button type="submit" class="btn btn-danger btn-sm"
                                                            onclick="return confirm('Delete this unit?');">
                                                            Delete
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- ================= ADD UNIT ================= -->
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header bg-info">
                                <h3 class="card-title">Add New Unit</h3>
                            </div>

                            <div class="card-body">
                                <form action="ctrl-unit/add-unit.php" method="POST">

                                    <div class="form-group">
                                        <label>Unit Name</label>
                                        <input type="text" class="form-control" name="unit_name" required>
                                    </div>

                                    <div class="form-group">
                                        <label>Unit Type</label>
                                        <select class="form-control" name="unit_type" required>
                                            <option value="">Select Unit Type</option>

                                            <?php
                                            $query = "SHOW COLUMNS FROM units LIKE 'unit_type'";
                                            $result = $conn->query($query);

                                            if ($result && $result->num_rows > 0) {
                                                $row = $result->fetch_assoc();
                                                $enum_values = str_replace(["enum(", ")", "'"], "", $row["Type"]);
                                                $unit_types = explode(",", $enum_values);

                                                foreach ($unit_types as $type) {
                                                    echo "<option value='$type'>$type</option>";
                                                }
                                            }
                                            ?>
                                        </select>
                                    </div>

                                    <button type="submit" class="btn btn-primary">Add Unit</button>

                                </form>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- ================= CONVERSION RULES ================= -->
                <div class="row mt-4">

                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header bg-info text-white">
                                <h3 class="card-title">Custom Conversion Rules</h3>
                            </div>

                            <div class="card-body">
                                <form action="ctrl-unit/add-conversion-rule.php" method="POST">
                                    <div class="row">

                                        <div class="col-md-4">
                                            <label>Base Unit</label>
                                            <select name="base_unit_id" class="form-control" required>
                                                <option value="">Select Base Unit</option>
                                                <?php
                                                $unitResult->data_seek(0);
                                                while ($unit = $unitResult->fetch_assoc()) { ?>
                                                    <option value="<?= $unit['unit_id']; ?>">
                                                        <?= $unit['unit_name']; ?>
                                                    </option>
                                                <?php } ?>
                                            </select>
                                        </div>

                                        <div class="col-md-4">
                                            <label>Target Unit</label>
                                            <select name="target_unit_id" class="form-control" required>
                                                <?php
                                                $unitResult->data_seek(0);
                                                while ($unit = $unitResult->fetch_assoc()) { ?>
                                                    <option value="<?= $unit['unit_id']; ?>">
                                                        <?= $unit['unit_name']; ?>
                                                    </option>
                                                <?php } ?>
                                            </select>
                                        </div>

                                        <div class="col-md-3">
                                            <label>Conversion Factor</label>
                                            <input type="number" step="0.01" class="form-control" name="conversion_factor" required>
                                        </div>

                                        <div class="col-md-1">
                                            <label>&nbsp;</label>
                                            <button type="submit" class="btn btn-success btn-block">Save</button>
                                        </div>

                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- ================= RULE TABLE ================= -->
                    <div class="col-md-12 mt-3">
                        <div class="card">
                            <div class="card-header bg-info text-white">
                                <h3 class="card-title">Existing Conversion Rules</h3>
                            </div>

                            <div class="card-body">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Base Unit</th>
                                            <th>Target Unit</th>
                                            <th>Factor</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($rule = $ruleResult->fetch_assoc()) { ?>
                                            <tr>
                                                <td><?= $rule['base_unit']; ?></td>
                                                <td><?= $rule['target_unit']; ?></td>
                                                <td><?= $rule['conversion_factor']; ?></td>
                                                <td>
                                                    <form action="ctrl-unit/delete-rule.php" method="POST">
                                                        <input type="hidden" name="rule_id" value="<?= $rule['rule_id']; ?>">
                                                        <button class="btn btn-danger btn-sm">Delete</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>

                        </div>
                    </div>

                </div>

            </div>
        </section>

    </div>

    <?php include '../../includes/footer.php'; ?>

</div>

<?php include '../../includes/script.php'; ?>
</body>
</html>