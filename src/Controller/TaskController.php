<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Task;
use App\Form\TaskType;
use App\Repository\TaskRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class TaskController extends AbstractController
{
    #[Route('/tasks', name: 'task_index')]
    public function index(TaskRepository $taskRepository): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        
        return $this->render('task/index.html.twig', [
            'tasks' => $taskRepository->findByAssignee($user),
        ]);
    }

    #[Route('/tasks/new', name: 'task_new')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $task = new Task();
        $form = $this->createForm(TaskType::class, $task);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($task);
            $entityManager->flush();

            return $this->redirectToRoute('task_index');
        }

        return $this->render('task/form.html.twig', [
            'task' => $task,
            'form' => $form,
        ]);
    }

    #[Route('/tasks/{id}/edit', name: 'task_edit', requirements: ['id' => '\d+'])]
    public function edit(int $id, Request $request, TaskRepository $taskRepository, EntityManagerInterface $entityManager): Response
    {
        $task = $this->findTaskOr404($id, $taskRepository);
        $this->denyUnlessAssignee($task);

        $form = $this->createForm(TaskType::class, $task);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('task_details', ['id' => $task->getId()]);
        }

        return $this->render('task/form.html.twig', [
            'task' => $task,
            'form' => $form,
        ]);
    }

    #[Route('/tasks/{id}/delete', name: 'task_delete', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function delete(Request $request, int $id, TaskRepository $taskRepository, EntityManagerInterface $entityManager): Response
    {
        $task = $this->findTaskOr404($id, $taskRepository);
        $this->denyUnlessAssignee($task);

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('delete'.$task->getId(), (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Invalid CSRF token.');
            }

            $entityManager->remove($task);
            $entityManager->flush();

            $this->addFlash('success', 'Task deleted successfully.');

            return $this->redirectToRoute('task_index');
        }

        return $this->render('task/task_delete_confirmation.html.twig', [
            'task' => $task,
        ]);
    }

    #[Route('/tasks/{id}', name: 'task_details', requirements: ['id' => '\d+'])]
    public function details(int $id, TaskRepository $taskRepository): Response
    {
        $task = $this->findTaskOr404($id, $taskRepository);
        $this->denyUnlessAssignee($task);

        return $this->render('task/details.html.twig', [
            'task' => $task,
        ]);
    }

    private function denyUnlessAssignee(Task $task): User
    {
        $user = $this->getUser();
        if (!$user instanceof User || $task->getAssignee() !== $user) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }


    private function findTaskOr404(int $id, TaskRepository $taskRepository): Task
    {
        $task = $taskRepository->find($id);
        if ($task === null) {
            throw $this->createNotFoundException('Task not found.');
        }

        return $task;
    }
}
