document.addEventListener("DOMContentLoaded", () => {

    const matrixInput = document.getElementById("matrix_no");
    const emailInput = document.getElementById("email");

    if (!matrixInput || !emailInput) {
        return;
    }

    const updateStudentEmail = () => {

        const matrixNo = matrixInput.value
            .replace(/\s/g, "")
            .toUpperCase();

        matrixInput.value = matrixNo;

        if (matrixNo === "") {

            emailInput.value = "";
            return;

        }

        emailInput.value =
            matrixNo.toLowerCase() +
            "@student.utem.edu.my";

    };

    matrixInput.addEventListener(
        "input",
        updateStudentEmail
    );

    matrixInput.addEventListener(
        "blur",
        updateStudentEmail
    );

    updateStudentEmail();

});