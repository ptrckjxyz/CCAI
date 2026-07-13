<form method="POST" action="scan_attendance.php">
    <input type="number" name="teacher_id" placeholder="Teacher ID"><br><br>

    <select name="qr_value">
        <option value="CCAI_ATTENDANCE_TIME_IN">TIME IN</option>
        <option value="CCAI_ATTENDANCE_BREAK_OUT">BREAK OUT</option>
        <option value="CCAI_ATTENDANCE_BREAK_IN">BREAK IN</option>
        <option value="CCAI_ATTENDANCE_TIME_OUT">TIME OUT</option>
    </select><br><br>

    <input type="text" name="log_time" value="<?php echo date('Y-m-d H:i:s'); ?>"><br><br>

    <button type="submit">Test Scan</button>
</form>